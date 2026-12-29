/**
 * CPU trilinear 3D LUT interpolation fallback executed in an inline Web Worker
 * when WebGL2 is unavailable.
 */

const WORKER_SOURCE = `
self.onmessage = function (e) {
  var msg = e.data;
  var pixels = new Uint8ClampedArray(msg.pixels);
  var lut = msg.lutData;
  var size = msg.size;
  var dMin = msg.domainMin;
  var dMax = msg.domainMax;
  var intensity = msg.intensity;
  var width = msg.width;
  var splitX = Math.round(width * msg.split);
  var maxIdx = size - 1;
  var rangeR = Math.max(dMax[0] - dMin[0], 1e-6);
  var rangeG = Math.max(dMax[1] - dMin[1], 1e-6);
  var rangeB = Math.max(dMax[2] - dMin[2], 1e-6);

  function sample(ri, gi, bi, ch) {
    var idx = ((bi * size + gi) * size + ri) * 4 + ch;
    return lut[idx];
  }

  var len = pixels.length;
  for (var i = 0; i < len; i += 4) {
    var px = (i >> 2) % width;
    if (px < splitX) {
      continue;
    }
    var r0 = pixels[i] / 255;
    var g0 = pixels[i + 1] / 255;
    var b0 = pixels[i + 2] / 255;

    var nr = Math.min(1, Math.max(0, (r0 - dMin[0]) / rangeR)) * maxIdx;
    var ng = Math.min(1, Math.max(0, (g0 - dMin[1]) / rangeG)) * maxIdx;
    var nb = Math.min(1, Math.max(0, (b0 - dMin[2]) / rangeB)) * maxIdx;

    var rL = Math.floor(nr), rH = Math.min(maxIdx, rL + 1), fr = nr - rL;
    var gL = Math.floor(ng), gH = Math.min(maxIdx, gL + 1), fg = ng - gL;
    var bL = Math.floor(nb), bH = Math.min(maxIdx, bL + 1), fb = nb - bL;

    for (var ch = 0; ch < 3; ch++) {
      var c000 = sample(rL, gL, bL, ch);
      var c100 = sample(rH, gL, bL, ch);
      var c010 = sample(rL, gH, bL, ch);
      var c110 = sample(rH, gH, bL, ch);
      var c001 = sample(rL, gL, bH, ch);
      var c101 = sample(rH, gL, bH, ch);
      var c011 = sample(rL, gH, bH, ch);
      var c111 = sample(rH, gH, bH, ch);

      var c00 = c000 + (c100 - c000) * fr;
      var c10 = c010 + (c110 - c010) * fr;
      var c01 = c001 + (c101 - c001) * fr;
      var c11 = c011 + (c111 - c011) * fr;

      var c0 = c00 + (c10 - c00) * fg;
      var c1 = c01 + (c11 - c01) * fg;
      var graded = c0 + (c1 - c0) * fb;
      var orig = ch === 0 ? r0 : (ch === 1 ? g0 : b0);
      var mixed = orig + (graded - orig) * intensity;
      pixels[i + ch] = Math.min(255, Math.max(0, Math.round(mixed * 255)));
    }
  }

  self.postMessage({ id: msg.id, pixels: pixels.buffer }, [pixels.buffer]);
};
`;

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

	async renderToCanvas( canvas, img, parsedLut, intensity, split = 0 ) {
		const w = canvas.width;
		const h = canvas.height;
		const ctx = canvas.getContext( '2d', { willReadFrequently: true } );
		ctx.drawImage( img, 0, 0, w, h );

		if ( ! parsedLut || intensity <= 0 || ! this.worker ) {
			return;
		}

		const imgData = ctx.getImageData( 0, 0, w, h );
		const buffer = imgData.data.buffer.slice( 0 );

		const id = ++this.reqId;
		const gradedPixels = await new Promise( ( resolve ) => {
			this.pending.set( id, resolve );
			this.worker.postMessage(
				{
					id,
					pixels: buffer,
					width: w,
					lutData: parsedLut.data,
					size: parsedLut.size,
					domainMin: parsedLut.domainMin,
					domainMax: parsedLut.domainMax,
					intensity,
					split,
				},
				[ buffer ]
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
