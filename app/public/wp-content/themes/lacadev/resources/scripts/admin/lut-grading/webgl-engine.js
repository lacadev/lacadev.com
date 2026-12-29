/**
 * WebGL2 3D LUT + procedural film grain + overlay texture rendering engine.
 * Pipeline order: Original -> LUT (intensity) -> Procedural Grain -> Overlay Texture (blend + opacity).
 * Supports RGBA16F/RGBA8, full-size export, MAX_TEXTURE_SIZE overlay downscale, and CPU Web Worker fallback.
 */

import { CpuLutFallback } from './cpu-worker';

const BLEND_MODE_INDEX = {
	screen: 0,
	multiply: 1,
	overlay: 2,
	soft_light: 3,
	lighten: 4,
	darken: 5,
};

const VERT_SRC = `#version 300 es
in vec2 a_pos;
in vec2 a_uv;
out vec2 v_uv;
void main() {
  v_uv = a_uv;
  gl_Position = vec4(a_pos, 0.0, 1.0);
}
`;

const FRAG_SRC = `#version 300 es
precision highp float;
precision highp sampler3D;

uniform sampler2D u_image;
uniform sampler3D u_lut;
uniform sampler2D u_overlay;

uniform float u_intensity;
uniform float u_lutSize;
uniform vec3 u_domainMin;
uniform vec3 u_domainMax;
uniform float u_split;
uniform int u_hasLut;

uniform vec2 u_sourceSize;
uniform float u_grainAmount;
uniform float u_grainSize;
uniform float u_grainSeed;

uniform int u_hasOverlay;
uniform int u_overlayBlend;
uniform float u_overlayOpacity;
uniform vec2 u_overlayFlip;
uniform int u_overlayRot;
uniform vec2 u_overlaySize;

in vec2 v_uv;
out vec4 outColor;

float hash12(vec2 p) {
  vec3 p3 = fract(vec3(p.xyx) * 0.1031);
  p3 += dot(p3, p3.yzx + 33.33);
  return fract((p3.x + p3.y) * p3.z);
}

vec3 blendColor(vec3 base, vec3 top, int mode) {
  if (mode == 0) {
    // Screen
    return 1.0 - (1.0 - base) * (1.0 - top);
  }
  if (mode == 1) {
    // Multiply
    return base * top;
  }
  if (mode == 2) {
    // Overlay
    vec3 lo = 2.0 * base * top;
    vec3 hi = 1.0 - 2.0 * (1.0 - base) * (1.0 - top);
    return mix(lo, hi, step(0.5, base));
  }
  if (mode == 3) {
    // Soft light (Pegtop)
    return (1.0 - 2.0 * top) * base * base + 2.0 * top * base;
  }
  if (mode == 4) {
    // Lighten
    return max(base, top);
  }
  // Darken (mode == 5)
  return min(base, top);
}

vec2 computeOverlayUv(vec2 uv) {
  float dstAspect = u_sourceSize.x / max(u_sourceSize.y, 1.0);
  bool swapped = (u_overlayRot == 1 || u_overlayRot == 3);
  float effW = swapped ? u_overlaySize.y : u_overlaySize.x;
  float effH = swapped ? u_overlaySize.x : u_overlaySize.y;
  float ovAspect = effW / max(effH, 1.0);

  vec2 p = uv - 0.5;
  if (ovAspect > dstAspect) {
    p.x *= (dstAspect / ovAspect);
  } else {
    p.y *= (ovAspect / dstAspect);
  }

  if (u_overlayFlip.x > 0.5) {
    p.x = -p.x;
  }
  if (u_overlayFlip.y > 0.5) {
    p.y = -p.y;
  }

  vec2 q = p;
  if (u_overlayRot == 1) {
    q = vec2(-p.y, p.x);
  } else if (u_overlayRot == 2) {
    q = vec2(-p.x, -p.y);
  } else if (u_overlayRot == 3) {
    q = vec2(p.y, -p.x);
  }

  return clamp(q + 0.5, 0.0, 1.0);
}

void main() {
  vec4 src = texture(u_image, v_uv);
  if (v_uv.x < u_split) {
    outColor = src;
    return;
  }

  vec3 color = src.rgb;

  // 1. 3D LUT
  if (u_hasLut == 1 && u_intensity > 0.0) {
    vec3 denom = max(u_domainMax - u_domainMin, vec3(0.000001));
    vec3 norm = clamp((color - u_domainMin) / denom, 0.0, 1.0);
    float scale = (u_lutSize - 1.0) / u_lutSize;
    float offset = 0.5 / u_lutSize;
    vec3 coord = norm * scale + offset;
    vec3 graded = texture(u_lut, coord).rgb;
    color = mix(color, graded, u_intensity);
  }

  // 2. Procedural monochrome film grain (scaled to original image pixels, midtone weighted)
  if (u_grainAmount > 0.0) {
    vec2 origCoord = vec2(v_uv.x, 1.0 - v_uv.y) * u_sourceSize;
    vec2 cell = floor(origCoord / max(u_grainSize, 1.0));
    vec2 seedOff = vec2(u_grainSeed * 17.31, u_grainSeed * 31.73);
    float n = (hash12(cell + seedOff) + hash12(cell + seedOff + 19.19)) - 1.0;
    float luma = dot(color, vec3(0.2126, 0.7152, 0.0722));
    float midWeight = 1.0 - 0.65 * abs(luma * 2.0 - 1.0);
    float delta = n * u_grainAmount * 0.24 * midWeight;
    color = clamp(color + vec3(delta), 0.0, 1.0);
  }

  // 3. Overlay texture (cover fit, flip, rotate, blend mode, opacity)
  if (u_hasOverlay == 1 && u_overlayOpacity > 0.0) {
    vec2 ovUv = computeOverlayUv(v_uv);
    vec4 ov = texture(u_overlay, ovUv);
    vec3 blended = blendColor(color, ov.rgb, u_overlayBlend);
    float alpha = clamp(u_overlayOpacity * ov.a, 0.0, 1.0);
    color = mix(color, blended, alpha);
  }

  outColor = vec4(color, src.a);
}
`;

function compileShader( gl, type, source ) {
	const shader = gl.createShader( type );
	gl.shaderSource( shader, source );
	gl.compileShader( shader );
	if ( ! gl.getShaderParameter( shader, gl.COMPILE_STATUS ) ) {
		const info = gl.getShaderInfoLog( shader ) || 'Shader compile error';
		gl.deleteShader( shader );
		throw new Error( info );
	}
	return shader;
}

function createProgram( gl ) {
	const vs = compileShader( gl, gl.VERTEX_SHADER, VERT_SRC );
	const fs = compileShader( gl, gl.FRAGMENT_SHADER, FRAG_SRC );
	const prog = gl.createProgram();
	gl.attachShader( prog, vs );
	gl.attachShader( prog, fs );
	gl.linkProgram( prog );
	gl.deleteShader( vs );
	gl.deleteShader( fs );
	if ( ! gl.getProgramParameter( prog, gl.LINK_STATUS ) ) {
		const info = gl.getProgramInfoLog( prog ) || 'Program link error';
		gl.deleteProgram( prog );
		throw new Error( info );
	}
	return prog;
}

function createGlPipeline( canvas ) {
	const gl = canvas.getContext( 'webgl2', {
		preserveDrawingBuffer: true,
		premultipliedAlpha: false,
		alpha: true,
		antialias: false,
	} );
	if ( ! gl ) {
		return null;
	}

	const program = createProgram( gl );
	const vao = gl.createVertexArray();
	const vbo = gl.createBuffer();

	gl.bindVertexArray( vao );
	gl.bindBuffer( gl.ARRAY_BUFFER, vbo );
	const quad = new Float32Array( [
		-1, -1, 0, 0, 1, -1, 1, 0, -1, 1, 0, 1, -1, 1, 0, 1, 1, -1, 1, 0, 1, 1,
		1, 1,
	] );
	gl.bufferData( gl.ARRAY_BUFFER, quad, gl.STATIC_DRAW );

	const aPos = gl.getAttribLocation( program, 'a_pos' );
	const aUv = gl.getAttribLocation( program, 'a_uv' );
	gl.enableVertexAttribArray( aPos );
	gl.vertexAttribPointer( aPos, 2, gl.FLOAT, false, 16, 0 );
	gl.enableVertexAttribArray( aUv );
	gl.vertexAttribPointer( aUv, 2, gl.FLOAT, false, 16, 8 );
	gl.bindVertexArray( null );

	const imageTex = gl.createTexture();
	gl.bindTexture( gl.TEXTURE_2D, imageTex );
	gl.texParameteri( gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE );
	gl.texParameteri( gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE );
	gl.texParameteri( gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR );
	gl.texParameteri( gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR );

	const lutTex = gl.createTexture();
	gl.bindTexture( gl.TEXTURE_3D, lutTex );
	gl.texParameteri( gl.TEXTURE_3D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE );
	gl.texParameteri( gl.TEXTURE_3D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE );
	gl.texParameteri( gl.TEXTURE_3D, gl.TEXTURE_WRAP_R, gl.CLAMP_TO_EDGE );
	gl.texParameteri( gl.TEXTURE_3D, gl.TEXTURE_MIN_FILTER, gl.LINEAR );
	gl.texParameteri( gl.TEXTURE_3D, gl.TEXTURE_MAG_FILTER, gl.LINEAR );
	gl.pixelStorei( gl.UNPACK_FLIP_Y_WEBGL, false );
	const dummyLut = new Uint8Array( [
		0, 0, 0, 255, 255, 0, 0, 255, 0, 255, 0, 255, 255, 255, 0, 255, 0, 0,
		255, 255, 255, 0, 255, 255, 0, 255, 255, 255, 255, 255, 255, 255,
	] );
	gl.texImage3D(
		gl.TEXTURE_3D,
		0,
		gl.RGBA8,
		2,
		2,
		2,
		0,
		gl.RGBA,
		gl.UNSIGNED_BYTE,
		dummyLut
	);

	// Dummy 1x1 overlay texture bound to TEXTURE2 so sampler2D u_overlay is always complete
	const overlayTex = gl.createTexture();
	gl.bindTexture( gl.TEXTURE_2D, overlayTex );
	gl.texParameteri( gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE );
	gl.texParameteri( gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE );
	gl.texParameteri( gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR );
	gl.texParameteri( gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR );
	gl.texImage2D(
		gl.TEXTURE_2D,
		0,
		gl.RGBA,
		1,
		1,
		0,
		gl.RGBA,
		gl.UNSIGNED_BYTE,
		new Uint8Array( [ 0, 0, 0, 255 ] )
	);

	const supportsFloatLinear = Boolean(
		gl.getExtension( 'OES_texture_float_linear' )
	);
	const maxTextureSize = gl.getParameter( gl.MAX_TEXTURE_SIZE ) || 4096;

	return {
		gl,
		program,
		vao,
		vbo,
		imageTex,
		lutTex,
		overlayTex,
		supportsFloatLinear,
		maxTextureSize,
		uniforms: {
			image: gl.getUniformLocation( program, 'u_image' ),
			lut: gl.getUniformLocation( program, 'u_lut' ),
			overlay: gl.getUniformLocation( program, 'u_overlay' ),
			intensity: gl.getUniformLocation( program, 'u_intensity' ),
			lutSize: gl.getUniformLocation( program, 'u_lutSize' ),
			domainMin: gl.getUniformLocation( program, 'u_domainMin' ),
			domainMax: gl.getUniformLocation( program, 'u_domainMax' ),
			split: gl.getUniformLocation( program, 'u_split' ),
			hasLut: gl.getUniformLocation( program, 'u_hasLut' ),
			sourceSize: gl.getUniformLocation( program, 'u_sourceSize' ),
			grainAmount: gl.getUniformLocation( program, 'u_grainAmount' ),
			grainSize: gl.getUniformLocation( program, 'u_grainSize' ),
			grainSeed: gl.getUniformLocation( program, 'u_grainSeed' ),
			hasOverlay: gl.getUniformLocation( program, 'u_hasOverlay' ),
			overlayBlend: gl.getUniformLocation( program, 'u_overlayBlend' ),
			overlayOpacity: gl.getUniformLocation(
				program,
				'u_overlayOpacity'
			),
			overlayFlip: gl.getUniformLocation( program, 'u_overlayFlip' ),
			overlayRot: gl.getUniformLocation( program, 'u_overlayRot' ),
			overlaySize: gl.getUniformLocation( program, 'u_overlaySize' ),
		},
		currentLutRef: null,
		currentOverlayRef: null,
		overlayDims: [ 1, 1 ],
	};
}

function fitSourceToMaxTex( img, maxTextureSize ) {
	const w = img.naturalWidth || img.width || 1;
	const h = img.naturalHeight || img.height || 1;
	if ( w <= maxTextureSize && h <= maxTextureSize ) {
		return { source: img, width: w, height: h };
	}
	const scale = maxTextureSize / Math.max( w, h );
	const nw = Math.max( 1, Math.floor( w * scale ) );
	const nh = Math.max( 1, Math.floor( h * scale ) );
	const tmp = document.createElement( 'canvas' );
	tmp.width = nw;
	tmp.height = nh;
	const ctx = tmp.getContext( '2d' );
	ctx.drawImage( img, 0, 0, nw, nh );
	return { source: tmp, width: nw, height: nh };
}

function uploadLutToPipeline( pipe, parsedLut ) {
	if ( ! parsedLut || pipe.currentLutRef === parsedLut ) {
		return;
	}
	const { gl, lutTex } = pipe;
	const s = parsedLut.size;
	gl.bindTexture( gl.TEXTURE_3D, lutTex );
	gl.pixelStorei( gl.UNPACK_FLIP_Y_WEBGL, false );
	gl.pixelStorei( gl.UNPACK_ALIGNMENT, 1 );

	gl.getError();
	gl.texImage3D(
		gl.TEXTURE_3D,
		0,
		gl.RGBA16F,
		s,
		s,
		s,
		0,
		gl.RGBA,
		gl.FLOAT,
		parsedLut.data
	);

	if ( gl.getError() !== gl.NO_ERROR ) {
		const u8 = new Uint8Array( parsedLut.data.length );
		for ( let i = 0; i < parsedLut.data.length; i++ ) {
			u8[ i ] = Math.min(
				255,
				Math.max( 0, Math.round( parsedLut.data[ i ] * 255 ) )
			);
		}
		gl.texImage3D(
			gl.TEXTURE_3D,
			0,
			gl.RGBA8,
			s,
			s,
			s,
			0,
			gl.RGBA,
			gl.UNSIGNED_BYTE,
			u8
		);
	}
	pipe.currentLutRef = parsedLut;
}

function uploadOverlayToPipeline( pipe, overlayImg ) {
	if ( ! overlayImg || pipe.currentOverlayRef === overlayImg ) {
		return;
	}
	const { gl, overlayTex, maxTextureSize } = pipe;
	const fitted = fitSourceToMaxTex( overlayImg, maxTextureSize );
	gl.bindTexture( gl.TEXTURE_2D, overlayTex );
	gl.pixelStorei( gl.UNPACK_FLIP_Y_WEBGL, true );
	gl.texImage2D(
		gl.TEXTURE_2D,
		0,
		gl.RGBA,
		gl.RGBA,
		gl.UNSIGNED_BYTE,
		fitted.source
	);
	gl.pixelStorei( gl.UNPACK_FLIP_Y_WEBGL, false );
	pipe.currentOverlayRef = overlayImg;
	pipe.overlayDims = [ fitted.width, fitted.height ];
}

function normalizeEffects( effects = {} ) {
	const grainAmount = Math.min(
		1,
		Math.max( 0, Number( effects.grainAmount || 0 ) )
	);
	const grainSize = Math.min(
		4,
		Math.max( 1, Number( effects.grainSize || 1.5 ) )
	);
	const grainSeed = Number.isFinite( Number( effects.grainSeed ) )
		? Number( effects.grainSeed )
		: 1;
	const overlayImage = effects.overlayImage || null;
	const overlayBlend =
		typeof effects.overlayBlend === 'string' &&
		Object.prototype.hasOwnProperty.call(
			BLEND_MODE_INDEX,
			effects.overlayBlend
		)
			? effects.overlayBlend
			: 'screen';
	const overlayOpacity = Math.min(
		1,
		Math.max( 0, Number( effects.overlayOpacity ?? 0.7 ) )
	);
	const overlayFlipH = Boolean( effects.overlayFlipH );
	const overlayFlipV = Boolean( effects.overlayFlipV );
	const rawRot = Number( effects.overlayRotate || 0 );
	const overlayRot = ( ( Math.round( rawRot / 90 ) % 4 ) + 4 ) % 4;

	return {
		grainAmount,
		grainSize,
		grainSeed,
		overlayImage,
		overlayBlend,
		overlayOpacity,
		overlayFlipH,
		overlayFlipV,
		overlayRot,
	};
}

function drawPipeline(
	pipe,
	width,
	height,
	sourceW,
	sourceH,
	parsedLut,
	intensity,
	split,
	effects = {}
) {
	const { gl, program, vao, imageTex, lutTex, overlayTex, uniforms } = pipe;
	const fx = normalizeEffects( effects );

	gl.viewport( 0, 0, width, height );
	gl.useProgram( program );

	gl.activeTexture( gl.TEXTURE0 );
	gl.bindTexture( gl.TEXTURE_2D, imageTex );
	gl.uniform1i( uniforms.image, 0 );

	gl.activeTexture( gl.TEXTURE1 );
	gl.bindTexture( gl.TEXTURE_3D, lutTex );
	gl.uniform1i( uniforms.lut, 1 );

	if ( parsedLut ) {
		uploadLutToPipeline( pipe, parsedLut );
		gl.uniform1i( uniforms.hasLut, 1 );
		gl.uniform1f( uniforms.lutSize, parsedLut.size );
		gl.uniform3fv( uniforms.domainMin, parsedLut.domainMin );
		gl.uniform3fv( uniforms.domainMax, parsedLut.domainMax );
	} else {
		gl.uniform1i( uniforms.hasLut, 0 );
		gl.uniform1f( uniforms.lutSize, 2 );
		gl.uniform3fv( uniforms.domainMin, [ 0, 0, 0 ] );
		gl.uniform3fv( uniforms.domainMax, [ 1, 1, 1 ] );
	}

	gl.activeTexture( gl.TEXTURE2 );
	gl.bindTexture( gl.TEXTURE_2D, overlayTex );
	gl.uniform1i( uniforms.overlay, 2 );

	if ( fx.overlayImage ) {
		uploadOverlayToPipeline( pipe, fx.overlayImage );
		gl.uniform1i( uniforms.hasOverlay, 1 );
		gl.uniform1i(
			uniforms.overlayBlend,
			BLEND_MODE_INDEX[ fx.overlayBlend ] ?? 0
		);
		gl.uniform1f( uniforms.overlayOpacity, fx.overlayOpacity );
		gl.uniform2f(
			uniforms.overlayFlip,
			fx.overlayFlipH ? 1.0 : 0.0,
			fx.overlayFlipV ? 1.0 : 0.0
		);
		gl.uniform1i( uniforms.overlayRot, fx.overlayRot );
		gl.uniform2f(
			uniforms.overlaySize,
			pipe.overlayDims[ 0 ],
			pipe.overlayDims[ 1 ]
		);
	} else {
		gl.uniform1i( uniforms.hasOverlay, 0 );
		gl.uniform1i( uniforms.overlayBlend, 0 );
		gl.uniform1f( uniforms.overlayOpacity, 0.0 );
		gl.uniform2f( uniforms.overlayFlip, 0.0, 0.0 );
		gl.uniform1i( uniforms.overlayRot, 0 );
		gl.uniform2f( uniforms.overlaySize, 1.0, 1.0 );
	}

	gl.uniform2f( uniforms.sourceSize, sourceW, sourceH );
	gl.uniform1f( uniforms.grainAmount, fx.grainAmount );
	gl.uniform1f( uniforms.grainSize, fx.grainSize );
	gl.uniform1f( uniforms.grainSeed, fx.grainSeed );

	gl.uniform1f( uniforms.intensity, intensity );
	gl.uniform1f( uniforms.split, split );

	gl.bindVertexArray( vao );
	gl.drawArrays( gl.TRIANGLES, 0, 6 );
	gl.bindVertexArray( null );
}

function disposePipeline( pipe ) {
	if ( ! pipe ) {
		return;
	}
	const { gl, imageTex, lutTex, overlayTex, vbo, vao, program } = pipe;
	gl.deleteTexture( imageTex );
	gl.deleteTexture( lutTex );
	gl.deleteTexture( overlayTex );
	gl.deleteBuffer( vbo );
	gl.deleteVertexArray( vao );
	gl.deleteProgram( program );
	const ext = gl.getExtension( 'WEBGL_lose_context' );
	if ( ext ) {
		ext.loseContext();
	}
}

export class LutRenderEngine {
	constructor( previewCanvas ) {
		this.previewCanvas = previewCanvas;
		this.previewPipe = null;
		this.thumbCanvas = null;
		this.thumbPipe = null;
		this.cpuFallback = null;
		this.image = null;
		this.usingCpu = false;

		try {
			this.previewPipe = createGlPipeline( previewCanvas );
		} catch {
			this.previewPipe = null;
		}

		if ( ! this.previewPipe ) {
			this.usingCpu = true;
			this.cpuFallback = new CpuLutFallback();
		}
	}

	setImage( img ) {
		this.image = img;

		const maxPreview = 1200;
		const scale = Math.min(
			1,
			maxPreview / Math.max( img.naturalWidth, img.naturalHeight )
		);
		const pw = Math.max( 1, Math.round( img.naturalWidth * scale ) );
		const ph = Math.max( 1, Math.round( img.naturalHeight * scale ) );
		this.previewCanvas.width = pw;
		this.previewCanvas.height = ph;

		if ( this.previewPipe ) {
			const { gl, imageTex, maxTextureSize } = this.previewPipe;
			const fitted = fitSourceToMaxTex( img, maxTextureSize );
			gl.bindTexture( gl.TEXTURE_2D, imageTex );
			gl.pixelStorei( gl.UNPACK_FLIP_Y_WEBGL, true );
			gl.texImage2D(
				gl.TEXTURE_2D,
				0,
				gl.RGBA,
				gl.RGBA,
				gl.UNSIGNED_BYTE,
				fitted.source
			);
			gl.pixelStorei( gl.UNPACK_FLIP_Y_WEBGL, false );
		}

		const thumbScale = Math.min(
			1,
			160 / Math.max( img.naturalWidth, img.naturalHeight )
		);
		const tw = Math.max( 1, Math.round( img.naturalWidth * thumbScale ) );
		const th = Math.max( 1, Math.round( img.naturalHeight * thumbScale ) );
		this.thumbCanvas = document.createElement( 'canvas' );
		this.thumbCanvas.width = tw;
		this.thumbCanvas.height = th;

		if ( ! this.usingCpu ) {
			if ( this.thumbPipe ) {
				disposePipeline( this.thumbPipe );
			}
			this.thumbPipe = createGlPipeline( this.thumbCanvas );
			if ( this.thumbPipe ) {
				const { gl, imageTex, maxTextureSize } = this.thumbPipe;
				const fitted = fitSourceToMaxTex( img, maxTextureSize );
				gl.bindTexture( gl.TEXTURE_2D, imageTex );
				gl.pixelStorei( gl.UNPACK_FLIP_Y_WEBGL, true );
				gl.texImage2D(
					gl.TEXTURE_2D,
					0,
					gl.RGBA,
					gl.RGBA,
					gl.UNSIGNED_BYTE,
					fitted.source
				);
				gl.pixelStorei( gl.UNPACK_FLIP_Y_WEBGL, false );
			}
		}
	}

	async renderPreview( parsedLut, intensity, split, effects = {} ) {
		if ( ! this.image ) {
			return;
		}
		if ( this.previewPipe ) {
			drawPipeline(
				this.previewPipe,
				this.previewCanvas.width,
				this.previewCanvas.height,
				this.image.naturalWidth,
				this.image.naturalHeight,
				parsedLut,
				intensity,
				split,
				effects
			);
			return;
		}
		await this.cpuFallback.renderToCanvas(
			this.previewCanvas,
			this.image,
			parsedLut,
			intensity,
			split,
			effects
		);
	}

	async renderThumbnailDataUrl( parsedLut ) {
		if ( ! this.image || ! this.thumbCanvas ) {
			return '';
		}
		if ( this.thumbPipe ) {
			drawPipeline(
				this.thumbPipe,
				this.thumbCanvas.width,
				this.thumbCanvas.height,
				this.image.naturalWidth,
				this.image.naturalHeight,
				parsedLut,
				1.0,
				0.0,
				{}
			);
			return this.thumbCanvas.toDataURL( 'image/jpeg', 0.82 );
		}
		await this.cpuFallback.renderToCanvas(
			this.thumbCanvas,
			this.image,
			parsedLut,
			1.0,
			0.0,
			{}
		);
		return this.thumbCanvas.toDataURL( 'image/jpeg', 0.82 );
	}

	async exportFullSizeBlob( parsedLut, intensity, mime, effects = {} ) {
		if ( ! this.image ) {
			throw new Error( 'No source image loaded' );
		}
		const w = this.image.naturalWidth;
		const h = this.image.naturalHeight;

		const qualityMap = {
			'image/jpeg': 0.92,
			'image/webp': 0.9,
		};
		const quality = qualityMap[ mime ];
		const exportCanvas = document.createElement( 'canvas' );
		exportCanvas.width = w;
		exportCanvas.height = h;

		if ( ! this.usingCpu ) {
			const pipe = createGlPipeline( exportCanvas );
			if ( ! pipe ) {
				throw new Error( 'WebGL2 unavailable' );
			}
			try {
				if ( w > pipe.maxTextureSize || h > pipe.maxTextureSize ) {
					const err = new Error( 'MAX_TEXTURE_SIZE' );
					err.code = 'MAX_TEXTURE_SIZE';
					throw err;
				}
				const { gl, imageTex } = pipe;
				gl.bindTexture( gl.TEXTURE_2D, imageTex );
				gl.pixelStorei( gl.UNPACK_FLIP_Y_WEBGL, true );
				gl.texImage2D(
					gl.TEXTURE_2D,
					0,
					gl.RGBA,
					gl.RGBA,
					gl.UNSIGNED_BYTE,
					this.image
				);
				gl.pixelStorei( gl.UNPACK_FLIP_Y_WEBGL, false );
				drawPipeline(
					pipe,
					w,
					h,
					w,
					h,
					parsedLut,
					intensity,
					0.0,
					effects
				);
				gl.finish();

				const blob = await new Promise( ( resolve ) =>
					exportCanvas.toBlob( ( b ) => resolve( b ), mime, quality )
				);
				if ( ! blob ) {
					throw new Error( 'Canvas export failed' );
				}
				return blob;
			} finally {
				disposePipeline( pipe );
			}
		}

		await this.cpuFallback.renderToCanvas(
			exportCanvas,
			this.image,
			parsedLut,
			intensity,
			0.0,
			effects
		);
		const blob = await new Promise( ( resolve ) =>
			exportCanvas.toBlob( ( b ) => resolve( b ), mime, quality )
		);
		if ( ! blob ) {
			throw new Error( 'Canvas export failed' );
		}
		return blob;
	}

	dispose() {
		disposePipeline( this.previewPipe );
		this.previewPipe = null;
		disposePipeline( this.thumbPipe );
		this.thumbPipe = null;
		if ( this.cpuFallback ) {
			this.cpuFallback.dispose();
			this.cpuFallback = null;
		}
		this.image = null;
	}
}
