/**
 * CPU trilinear 3D LUT + procedural monochrome film grain + overlay texture fallback
 * executed in an inline Web Worker when WebGL2 is unavailable.
 * Exact same order as WebGL2 shader: Original -> LUT -> Grain -> Overlay (cover + flip + rotate + blend + opacity).
 */

const BLEND_MODE_INDEX = {
	screen: 0,
	multiply: 1,
	overlay: 2,
	soft_light: 3,
	lighten: 4,
	darken: 5,
};

const WORKER_SOURCE = `
function fract(x) {
  return x - Math.floor(x);
}

function hash12(px, py) {
  var x = fract(px * 0.1031);
  var y = fract(py * 0.1031);
  var z = fract(px * 0.1031);
  var d = x * (y + 33.33) + y * (z + 33.33) + z * (x + 33.33);
  x += d;
  y += d;
  z += d;
  return fract((x + y) * z);
}

function blendCh(base, top, mode) {
  if (mode === 0) {
    return 1 - (1 - base) * (1 - top);
  }
  if (mode === 1) {
    return base * top;
  }
  if (mode === 2) {
    return base < 0.5 ? 2 * base * top : 1 - 2 * (1 - base) * (1 - top);
  }
  if (mode === 3) {
    return (1 - 2 * top) * base * base + 2 * top * base;
  }
  if (mode === 4) {
    return base > top ? base : top;
  }
  return base < top ? base : top;
}

self.onmessage = function (e) {
  var msg = e.data;
  var pixels = new Uint8ClampedArray(msg.pixels);
  var width = msg.width;
  var height = msg.height;
  var sourceW = msg.sourceW || width;
  var sourceH = msg.sourceH || height;
  var splitX = Math.round(width * msg.split);

  var hasLut = Boolean(msg.lutData && msg.intensity > 0);
  var lut = msg.lutData;
  var size = msg.size || 2;
  var dMin = msg.domainMin || [0, 0, 0];
  var dMax = msg.domainMax || [1, 1, 1];
  var intensity = msg.intensity || 0;
  var maxIdx = size - 1;
  var rangeR = Math.max(dMax[0] - dMin[0], 1e-6);
  var rangeG = Math.max(dMax[1] - dMin[1], 1e-6);
  var rangeB = Math.max(dMax[2] - dMin[2], 1e-6);

  var grainAmount = msg.grainAmount || 0;
  var grainSize = Math.max(1, msg.grainSize || 1);
  var grainSeed = msg.grainSeed || 1;
  var seedOffX = grainSeed * 17.31;
  var seedOffY = grainSeed * 31.73;

  var ovPixels = msg.ovPixels ? new Uint8ClampedArray(msg.ovPixels) : null;
  var ovW = msg.ovW || 0;
  var ovH = msg.ovH || 0;
  var hasOv = Boolean(ovPixels && ovW > 0 && ovH > 0 && msg.ovOpacity > 0);
  var ovBlend = msg.ovBlend || 0;
  var ovOpacity = msg.ovOpacity || 0;
  var ovFlipH = Boolean(msg.ovFlipH);
  var ovFlipV = Boolean(msg.ovFlipV);
  var ovRot = msg.ovRot || 0;

  var dstAspect = sourceW / Math.max(sourceH, 1);
  var swapped = (ovRot === 1 || ovRot === 3);
  var effOvW = swapped ? ovH : ovW;
  var effOvH = swapped ? ovW : ovH;
  var ovAspect = effOvW / Math.max(effOvH, 1);

  function sampleLut(ri, gi, bi, ch) {
    var idx = ((bi * size + gi) * size + ri) * 4 + ch;
    return lut[idx];
  }

  for (var y = 0; y < height; y++) {
    var uvYDown = (y + 0.5) / height;
    var uvYUp = 1 - uvYDown;
    for (var x = 0; x < width; x++) {
      if (x < splitX) {
        continue;
      }
      var i = (y * width + x) * 4;
      var r = pixels[i] / 255;
      var g = pixels[i + 1] / 255;
      var b = pixels[i + 2] / 255;

      // 1. 3D LUT
      if (hasLut) {
        var nr = Math.min(1, Math.max(0, (r - dMin[0]) / rangeR)) * maxIdx;
        var ng = Math.min(1, Math.max(0, (g - dMin[1]) / rangeG)) * maxIdx;
        var nb = Math.min(1, Math.max(0, (b - dMin[2]) / rangeB)) * maxIdx;

        var rL = Math.floor(nr), rH = Math.min(maxIdx, rL + 1), fr = nr - rL;
        var gL = Math.floor(ng), gH = Math.min(maxIdx, gL + 1), fg = ng - gL;
        var bL = Math.floor(nb), bH = Math.min(maxIdx, bL + 1), fb = nb - bL;

        var outCh = [r, g, b];
        for (var ch = 0; ch < 3; ch++) {
          var c000 = sampleLut(rL, gL, bL, ch);
          var c100 = sampleLut(rH, gL, bL, ch);
          var c010 = sampleLut(rL, gH, bL, ch);
          var c110 = sampleLut(rH, gH, bL, ch);
          var c001 = sampleLut(rL, gL, bH, ch);
          var c101 = sampleLut(rH, gL, bH, ch);
          var c011 = sampleLut(rL, gH, bH, ch);
          var c111 = sampleLut(rH, gH, bH, ch);

          var c00 = c000 + (c100 - c000) * fr;
          var c10 = c010 + (c110 - c010) * fr;
          var c01 = c001 + (c101 - c001) * fr;
          var c11 = c011 + (c111 - c011) * fr;

          var c0 = c00 + (c10 - c00) * fg;
          var c1 = c01 + (c11 - c01) * fg;
          var graded = c0 + (c1 - c0) * fb;
          outCh[ch] = outCh[ch] + (graded - outCh[ch]) * intensity;
        }
        r = outCh[0];
        g = outCh[1];
        b = outCh[2];
      }

      // 2. Procedural monochrome film grain
      if (grainAmount > 0) {
        var uvX = (x + 0.5) / width;
        var cellX = Math.floor((uvX * sourceW) / grainSize);
        var cellY = Math.floor((uvYDown * sourceH) / grainSize);
        var n = (hash12(cellX + seedOffX, cellY + seedOffY) + hash12(cellX + seedOffX + 19.19, cellY + seedOffY + 19.19)) - 1;
        var luma = 0.2126 * r + 0.7152 * g + 0.0722 * b;
        var midW = 1 - 0.65 * Math.abs(luma * 2 - 1);
        var delta = n * grainAmount * 0.24 * midW;
        r = Math.min(1, Math.max(0, r + delta));
        g = Math.min(1, Math.max(0, g + delta));
        b = Math.min(1, Math.max(0, b + delta));
      }

      // 3. Overlay texture (cover + flip + rotate + blend + opacity)
      if (hasOv) {
        var px = ((x + 0.5) / width) - 0.5;
        var py = uvYUp - 0.5;
        if (ovAspect > dstAspect) {
          px *= (dstAspect / ovAspect);
        } else {
          py *= (ovAspect / dstAspect);
        }
        if (ovFlipH) px = -px;
        if (ovFlipV) py = -py;

        var qx = px, qy = py;
        if (ovRot === 1) {
          qx = -py; qy = px;
        } else if (ovRot === 2) {
          qx = -px; qy = -py;
        } else if (ovRot === 3) {
          qx = py; qy = -px;
        }

        var ovU = Math.min(1, Math.max(0, qx + 0.5));
        var ovVUp = Math.min(1, Math.max(0, qy + 0.5));
        var ovX = Math.min(ovW - 1, Math.max(0, Math.floor(ovU * ovW)));
        var ovY = Math.min(ovH - 1, Math.max(0, Math.floor((1 - ovVUp) * ovH)));
        var oi = (ovY * ovW + ovX) * 4;
        var or = ovPixels[oi] / 255;
        var og = ovPixels[oi + 1] / 255;
        var ob = ovPixels[oi + 2] / 255;
        var oa = (ovPixels[oi + 3] / 255) * ovOpacity;

        r = r + (blendCh(r, or, ovBlend) - r) * oa;
        g = g + (blendCh(g, og, ovBlend) - g) * oa;
        b = b + (blendCh(b, ob, ovBlend) - b) * oa;
      }

      pixels[i]     = Math.min(255, Math.max(0, Math.round(r * 255)));
      pixels[i + 1] = Math.min(255, Math.max(0, Math.round(g * 255)));
      pixels[i + 2] = Math.min(255, Math.max(0, Math.round(b * 255)));
    }
  }

  self.postMessage({ id: msg.id, pixels: pixels.buffer }, [pixels.buffer]);
};
`;

function extractOverlayPixels( ovImg ) {
	const maxEdge = 2048;
	const origW = ovImg.naturalWidth || ovImg.width || 1;
	const origH = ovImg.naturalHeight || ovImg.height || 1;
	const scale = Math.min( 1, maxEdge / Math.max( origW, origH ) );
	const w = Math.max( 1, Math.round( origW * scale ) );
	const h = Math.max( 1, Math.round( origH * scale ) );
	const c = document.createElement( 'canvas' );
	c.width = w;
	c.height = h;
	const ctx = c.getContext( '2d', { willReadFrequently: true } );
	ctx.drawImage( ovImg, 0, 0, w, h );
	const data = ctx.getImageData( 0, 0, w, h ).data;
	return { buffer: data.buffer.slice( 0 ), width: w, height: h };
}

export class CpuLutFallback {
	constructor() {
		this.blobUrl = null;
		this.worker = null;
		this.reqId = 0;
		this.pending = new Map();

		if (
			typeof window.Worker !== 'undefined' &&
			typeof Blob !== 'undefined'
		) {
			const blob = new Blob( [ WORKER_SOURCE ], {
				type: 'application/javascript',
			} );
			this.blobUrl = URL.createObjectURL( blob );
			this.worker = new window.Worker( this.blobUrl );
			this.worker.onmessage = ( event ) => {
				const { id, pixels } = event.data || {};
				const resolver = this.pending.get( id );
				if ( resolver ) {
					this.pending.delete( id );
					resolver( new Uint8ClampedArray( pixels ) );
				}
			};
		}
	}

	async renderToCanvas(
		canvas,
		img,
		parsedLut,
		intensity,
		split = 0,
		effects = {}
	) {
		const w = canvas.width;
		const h = canvas.height;
		const ctx = canvas.getContext( '2d', { willReadFrequently: true } );
		ctx.drawImage( img, 0, 0, w, h );

		const grainAmount = Math.min(
			1,
			Math.max( 0, Number( effects.grainAmount || 0 ) )
		);
		const hasLut = Boolean( parsedLut && intensity > 0 );
		const hasOv = Boolean(
			effects.overlayImage && Number( effects.overlayOpacity ?? 0.7 ) > 0
		);

		if ( ( ! hasLut && grainAmount <= 0 && ! hasOv ) || ! this.worker ) {
			return;
		}

		const grainSize = Math.min(
			4,
			Math.max( 1, Number( effects.grainSize || 1.5 ) )
		);
		const grainSeed = Number.isFinite( Number( effects.grainSeed ) )
			? Number( effects.grainSeed )
			: 1;

		const imgData = ctx.getImageData( 0, 0, w, h );
		const buffer = imgData.data.buffer.slice( 0 );
		const transfer = [ buffer ];

		let ovBuffer = null;
		let ovW = 0;
		let ovH = 0;
		if ( hasOv ) {
			const extracted = extractOverlayPixels( effects.overlayImage );
			ovBuffer = extracted.buffer;
			ovW = extracted.width;
			ovH = extracted.height;
			transfer.push( ovBuffer );
		}

		const rawRot = Number( effects.overlayRotate || 0 );
		const ovRot = ( ( Math.round( rawRot / 90 ) % 4 ) + 4 ) % 4;
		const ovBlend =
			BLEND_MODE_INDEX[ effects.overlayBlend || 'screen' ] ?? 0;

		const id = ++this.reqId;
		const gradedPixels = await new Promise( ( resolve ) => {
			this.pending.set( id, resolve );
			this.worker.postMessage(
				{
					id,
					pixels: buffer,
					width: w,
					height: h,
					sourceW: img.naturalWidth || w,
					sourceH: img.naturalHeight || h,
					lutData: parsedLut ? parsedLut.data : null,
					size: parsedLut ? parsedLut.size : 2,
					domainMin: parsedLut ? parsedLut.domainMin : [ 0, 0, 0 ],
					domainMax: parsedLut ? parsedLut.domainMax : [ 1, 1, 1 ],
					intensity: hasLut ? intensity : 0,
					split,
					grainAmount,
					grainSize,
					grainSeed,
					ovPixels: ovBuffer,
					ovW,
					ovH,
					ovBlend,
					ovOpacity: hasOv
						? Math.min(
								1,
								Math.max(
									0,
									Number( effects.overlayOpacity ?? 0.7 )
								)
						  )
						: 0,
					ovFlipH: Boolean( effects.overlayFlipH ),
					ovFlipV: Boolean( effects.overlayFlipV ),
					ovRot,
				},
				transfer
			);
		} );

		const out = new window.ImageData( gradedPixels, w, h );
		ctx.putImageData( out, 0, 0 );
	}

	dispose() {
		if ( this.worker ) {
			this.worker.terminate();
			this.worker = null;
		}
		if ( this.blobUrl ) {
			URL.revokeObjectURL( this.blobUrl );
			this.blobUrl = null;
		}
		this.pending.clear();
	}
}
