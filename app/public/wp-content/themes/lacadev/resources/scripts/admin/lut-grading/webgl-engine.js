/**
 * WebGL2 3D LUT rendering engine with automatic RGBA16F/RGBA8 support,
 * framebuffer-backed full-size export, and CPU Web Worker fallback.
 */

import { CpuLutFallback } from './cpu-worker';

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
uniform float u_intensity;
uniform float u_lutSize;
uniform vec3 u_domainMin;
uniform vec3 u_domainMax;
uniform float u_split;
uniform int u_hasLut;

in vec2 v_uv;
out vec4 outColor;

void main() {
  vec4 src = texture(u_image, v_uv);
  if (u_hasLut == 0 || v_uv.x < u_split) {
    outColor = src;
    return;
  }
  vec3 denom = max(u_domainMax - u_domainMin, vec3(0.000001));
  vec3 norm = clamp((src.rgb - u_domainMin) / denom, 0.0, 1.0);
  float scale = (u_lutSize - 1.0) / u_lutSize;
  float offset = 0.5 / u_lutSize;
  vec3 coord = norm * scale + offset;
  vec3 graded = texture(u_lut, coord).rgb;
  outColor = vec4(mix(src.rgb, graded, u_intensity), src.a);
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
	// x, y, u, v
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
	// Initialize with a complete 2x2x2 identity 3D texture so TEXTURE1 is always valid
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
		supportsFloatLinear,
		maxTextureSize,
		uniforms: {
			image: gl.getUniformLocation( program, 'u_image' ),
			lut: gl.getUniformLocation( program, 'u_lut' ),
			intensity: gl.getUniformLocation( program, 'u_intensity' ),
			lutSize: gl.getUniformLocation( program, 'u_lutSize' ),
			domainMin: gl.getUniformLocation( program, 'u_domainMin' ),
			domainMax: gl.getUniformLocation( program, 'u_domainMax' ),
			split: gl.getUniformLocation( program, 'u_split' ),
			hasLut: gl.getUniformLocation( program, 'u_hasLut' ),
		},
		currentLutRef: null,
	};
}

function uploadLutToPipeline( pipe, parsedLut ) {
	if ( ! parsedLut || pipe.currentLutRef === parsedLut ) {
		return;
	}
	const { gl, lutTex } = pipe;
	const s = parsedLut.size;
	gl.bindTexture( gl.TEXTURE_3D, lutTex );
	// Never flip Y on 3D LUT data (UNPACK_FLIP_Y_WEBGL is global and breaks texImage3D)
	gl.pixelStorei( gl.UNPACK_FLIP_Y_WEBGL, false );
	gl.pixelStorei( gl.UNPACK_ALIGNMENT, 1 );

	// Clear any prior GL error before attempting RGBA16F upload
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

function drawPipeline( pipe, width, height, parsedLut, intensity, split ) {
	const { gl, program, vao, imageTex, lutTex, uniforms } = pipe;
	gl.viewport( 0, 0, width, height );
	gl.useProgram( program );

	gl.activeTexture( gl.TEXTURE0 );
	gl.bindTexture( gl.TEXTURE_2D, imageTex );
	gl.uniform1i( uniforms.image, 0 );

	// Always bind sampler3D u_lut to TEXTURE1 so it never collides with sampler2D on TEXTURE0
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
	const { gl, imageTex, lutTex, vbo, vao, program } = pipe;
	gl.deleteTexture( imageTex );
	gl.deleteTexture( lutTex );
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

		// Fit preview canvas nicely (max 1200px long edge for crisp, responsive preview)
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
			const { gl, imageTex } = this.previewPipe;
			gl.bindTexture( gl.TEXTURE_2D, imageTex );
			gl.pixelStorei( gl.UNPACK_FLIP_Y_WEBGL, true );
			gl.texImage2D(
				gl.TEXTURE_2D,
				0,
				gl.RGBA,
				gl.RGBA,
				gl.UNSIGNED_BYTE,
				img
			);
			gl.pixelStorei( gl.UNPACK_FLIP_Y_WEBGL, false );
		}

		// Prepare tiny thumbnail source (~160px wide)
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
				const { gl, imageTex } = this.thumbPipe;
				gl.bindTexture( gl.TEXTURE_2D, imageTex );
				gl.pixelStorei( gl.UNPACK_FLIP_Y_WEBGL, true );
				gl.texImage2D(
					gl.TEXTURE_2D,
					0,
					gl.RGBA,
					gl.RGBA,
					gl.UNSIGNED_BYTE,
					img
				);
				gl.pixelStorei( gl.UNPACK_FLIP_Y_WEBGL, false );
			}
		}
	}

	async renderPreview( parsedLut, intensity, split ) {
		if ( ! this.image ) {
			return;
		}
		if ( this.previewPipe ) {
			drawPipeline(
				this.previewPipe,
				this.previewCanvas.width,
				this.previewCanvas.height,
				parsedLut,
				intensity,
				split
			);
			return;
		}
		await this.cpuFallback.renderToCanvas(
			this.previewCanvas,
			this.image,
			parsedLut,
			intensity,
			split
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
				parsedLut,
				1.0,
				0.0
			);
			return this.thumbCanvas.toDataURL( 'image/jpeg', 0.82 );
		}
		await this.cpuFallback.renderToCanvas(
			this.thumbCanvas,
			this.image,
			parsedLut,
			1.0,
			0.0
		);
		return this.thumbCanvas.toDataURL( 'image/jpeg', 0.82 );
	}

	async exportFullSizeBlob( parsedLut, intensity, mime ) {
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
				drawPipeline( pipe, w, h, parsedLut, intensity, 0.0 );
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
			0.0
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
