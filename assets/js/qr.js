/* A small QR code encoder for the "Write a review" link: byte mode, error correction level M, versions 1–10
   (up to 213 bytes – a Google link needs about 80). The steps follow the QR standard (ISO/IEC 18004) as laid out in
   Project Nayuki's reference encoder (MIT). window.devenziQr( text ) gives { size, dark( x, y ) } or null. */
( function () {
	// Level M, versions 1–10: error correction codewords per block and number of blocks.
	var ECC = [ 0, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26 ];
	var BLOCKS = [ 0, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5 ];

	function rawModules( ver ) {
		var r = ( 16 * ver + 128 ) * ver + 64;
		if ( ver >= 2 ) {
			var n = Math.floor( ver / 7 ) + 2;
			r -= ( 25 * n - 10 ) * n - 55;
			if ( ver >= 7 ) {
				r -= 36;
			}
		}
		return r;
	}
	function dataCodewords( ver ) {
		return Math.floor( rawModules( ver ) / 8 ) - ECC[ ver ] * BLOCKS[ ver ];
	}
	function mul( x, y ) {
		var z = 0;
		for ( var i = 7; i >= 0; i-- ) {
			z = ( z << 1 ) ^ ( ( z >>> 7 ) * 0x11d );
			z ^= ( ( y >>> i ) & 1 ) * x;
		}
		return z & 0xff;
	}
	function divisor( degree ) {
		var r = [];
		for ( var i = 0; i < degree - 1; i++ ) {
			r.push( 0 );
		}
		r.push( 1 );
		var root = 1;
		for ( i = 0; i < degree; i++ ) {
			for ( var j = 0; j < r.length; j++ ) {
				r[ j ] = mul( r[ j ], root );
				if ( j + 1 < r.length ) {
					r[ j ] ^= r[ j + 1 ];
				}
			}
			root = mul( root, 0x02 );
		}
		return r;
	}
	function remainder( data, div ) {
		var r = div.map( function () {
			return 0;
		} );
		data.forEach( function ( b ) {
			var f = b ^ r.shift();
			r.push( 0 );
			div.forEach( function ( c, i ) {
				r[ i ] ^= mul( c, f );
			} );
		} );
		return r;
	}
	function utf8( text ) {
		var s = unescape( encodeURIComponent( text ) );
		var out = [];
		for ( var i = 0; i < s.length; i++ ) {
			out.push( s.charCodeAt( i ) );
		}
		return out;
	}

	window.devenziQr = function ( text ) {
		var bytes = utf8( text );
		var ver = 1;
		while ( ver <= 10 && 4 + ( ver < 10 ? 8 : 16 ) + bytes.length * 8 > dataCodewords( ver ) * 8 ) {
			ver++;
		}
		if ( ver > 10 ) {
			return null;
		}
		// The data bits: mode "byte", the length, the bytes, a terminator, padding.
		var bits = [];
		function put( val, len ) {
			for ( var i = len - 1; i >= 0; i-- ) {
				bits.push( ( val >>> i ) & 1 );
			}
		}
		put( 4, 4 );
		put( bytes.length, ver < 10 ? 8 : 16 );
		bytes.forEach( function ( b ) {
			put( b, 8 );
		} );
		var cap = dataCodewords( ver ) * 8;
		put( 0, Math.min( 4, cap - bits.length ) );
		put( 0, ( 8 - bits.length % 8 ) % 8 );
		for ( var pad = 0xec; bits.length < cap; pad ^= 0xec ^ 0x11 ) {
			put( pad, 8 );
		}
		var data = [];
		for ( var i = 0; i < bits.length; i += 8 ) {
			data.push( parseInt( bits.slice( i, i + 8 ).join( '' ), 2 ) );
		}

		// Blocks with error correction, interleaved.
		var nBlocks = BLOCKS[ ver ];
		var eccLen = ECC[ ver ];
		var raw = Math.floor( rawModules( ver ) / 8 );
		var nShort = nBlocks - raw % nBlocks;
		var shortLen = Math.floor( raw / nBlocks );
		var div = divisor( eccLen );
		var blocks = [];
		for ( var b = 0, k = 0; b < nBlocks; b++ ) {
			var dat = data.slice( k, k + shortLen - eccLen + ( b < nShort ? 0 : 1 ) );
			k += dat.length;
			var ecc = remainder( dat, div );
			if ( b < nShort ) {
				dat.push( 0 );
			}
			blocks.push( dat.concat( ecc ) );
		}
		var words = [];
		for ( i = 0; i < blocks[ 0 ].length; i++ ) {
			for ( var j = 0; j < blocks.length; j++ ) {
				if ( i !== shortLen - eccLen || j >= nShort ) {
					words.push( blocks[ j ][ i ] );
				}
			}
		}

		// The matrix: patterns first, then the data, then the best of the eight masks.
		var size = ver * 4 + 17;
		var mod = [];
		var fn = [];
		for ( var y = 0; y < size; y++ ) {
			mod.push( new Array( size ).fill( false ) );
			fn.push( new Array( size ).fill( false ) );
		}
		function set( x, y, dark ) {
			mod[ y ][ x ] = dark;
			fn[ y ][ x ] = true;
		}
		for ( i = 0; i < size; i++ ) {
			set( 6, i, i % 2 === 0 );
			set( i, 6, i % 2 === 0 );
		}
		function finder( cx, cy ) {
			for ( var dy = -4; dy <= 4; dy++ ) {
				for ( var dx = -4; dx <= 4; dx++ ) {
					var d = Math.max( Math.abs( dx ), Math.abs( dy ) );
					var xx = cx + dx;
					var yy = cy + dy;
					if ( xx >= 0 && xx < size && yy >= 0 && yy < size ) {
						set( xx, yy, d !== 2 && d !== 4 );
					}
				}
			}
		}
		finder( 3, 3 );
		finder( size - 4, 3 );
		finder( 3, size - 4 );
		var align = [];
		if ( ver > 1 ) {
			var n = Math.floor( ver / 7 ) + 2;
			var step = Math.ceil( ( ver * 4 + 4 ) / ( n * 2 - 2 ) ) * 2;
			align = [ 6 ];
			for ( var pos = size - 7; align.length < n; pos -= step ) {
				align.splice( 1, 0, pos );
			}
		}
		align.forEach( function ( ay, ai ) {
			align.forEach( function ( ax, aj ) {
				if ( ( 0 === ai && 0 === aj ) || ( 0 === ai && aj === align.length - 1 ) || ( ai === align.length - 1 && 0 === aj ) ) {
					return;
				}
				for ( var dy = -2; dy <= 2; dy++ ) {
					for ( var dx = -2; dx <= 2; dx++ ) {
						set( ax + dx, ay + dy, Math.max( Math.abs( dx ), Math.abs( dy ) ) !== 1 );
					}
				}
			} );
		} );
		function format( mask ) {
			var d = ( 0 << 3 ) | mask; // Level M has the format bits 00.
			var rem = d;
			for ( var q = 0; q < 10; q++ ) {
				rem = ( rem << 1 ) ^ ( ( rem >>> 9 ) * 0x537 );
			}
			var f = ( ( d << 10 ) | rem ) ^ 0x5412;
			var bit = function ( t ) {
				return ( ( f >>> t ) & 1 ) !== 0;
			};
			for ( q = 0; q <= 5; q++ ) {
				set( 8, q, bit( q ) );
			}
			set( 8, 7, bit( 6 ) );
			set( 8, 8, bit( 7 ) );
			set( 7, 8, bit( 8 ) );
			for ( q = 9; q < 15; q++ ) {
				set( 14 - q, 8, bit( q ) );
			}
			for ( q = 0; q < 8; q++ ) {
				set( size - 1 - q, 8, bit( q ) );
			}
			for ( q = 8; q < 15; q++ ) {
				set( 8, size - 15 + q, bit( q ) );
			}
			set( 8, size - 8, true );
		}
		format( 0 );
		if ( ver >= 7 ) {
			var vr = ver;
			for ( i = 0; i < 12; i++ ) {
				vr = ( vr << 1 ) ^ ( ( vr >>> 11 ) * 0x1f25 );
			}
			var vb = ( ver << 12 ) | vr;
			for ( i = 0; i < 18; i++ ) {
				var on = ( ( vb >>> i ) & 1 ) !== 0;
				var a = size - 11 + i % 3;
				var c = Math.floor( i / 3 );
				set( a, c, on );
				set( c, a, on );
			}
		}
		// Data in the zigzag from the bottom right.
		for ( var right = size - 1, at = 0; right >= 1; right -= 2 ) {
			if ( 6 === right ) {
				right = 5;
			}
			for ( var v = 0; v < size; v++ ) {
				for ( j = 0; j < 2; j++ ) {
					var x = right - j;
					var yy = ( ( right + 1 ) & 2 ) === 0 ? size - 1 - v : v;
					if ( ! fn[ yy ][ x ] && at < words.length * 8 ) {
						mod[ yy ][ x ] = ( ( words[ at >>> 3 ] >>> ( 7 - ( at & 7 ) ) ) & 1 ) !== 0;
						at++;
					}
				}
			}
		}
		function flip( mask ) {
			for ( var my = 0; my < size; my++ ) {
				for ( var mx = 0; mx < size; mx++ ) {
					var inv;
					switch ( mask ) {
						case 0: inv = ( mx + my ) % 2 === 0; break;
						case 1: inv = my % 2 === 0; break;
						case 2: inv = mx % 3 === 0; break;
						case 3: inv = ( mx + my ) % 3 === 0; break;
						case 4: inv = ( Math.floor( mx / 3 ) + Math.floor( my / 2 ) ) % 2 === 0; break;
						case 5: inv = ( mx * my ) % 2 + ( mx * my ) % 3 === 0; break;
						case 6: inv = ( ( mx * my ) % 2 + ( mx * my ) % 3 ) % 2 === 0; break;
						default: inv = ( ( mx + my ) % 2 + ( mx * my ) % 3 ) % 2 === 0;
					}
					if ( inv && ! fn[ my ][ mx ] ) {
						mod[ my ][ mx ] = ! mod[ my ][ mx ];
					}
				}
			}
		}
		// Penalty: long runs, 2×2 blocks, patterns that look like a finder, imbalance of dark and light.
		function penalty() {
			var p = 0;
			var dark = 0;
			var line = function ( get ) {
				var runColor = get( 0 );
				var run = 1;
				var cells = [ runColor ];
				for ( var t = 1; t < size; t++ ) {
					var col = get( t );
					cells.push( col );
					if ( col === runColor ) {
						run++;
						if ( 5 === run ) {
							p += 3;
						} else if ( run > 5 ) {
							p++;
						}
					} else {
						runColor = col;
						run = 1;
					}
				}
				var s = cells.map( function ( d ) {
					return d ? '1' : '0';
				} ).join( '' );
				var pat = /(?=(10111010000|00001011101))/g;
				while ( pat.exec( s ) ) {
					p += 40;
					pat.lastIndex++;
				}
			};
			for ( var py = 0; py < size; py++ ) {
				line( function ( t ) {
					return mod[ py ][ t ];
				} );
			}
			for ( var px = 0; px < size; px++ ) {
				line( function ( t ) {
					return mod[ t ][ px ];
				} );
			}
			for ( py = 0; py < size; py++ ) {
				for ( px = 0; px < size; px++ ) {
					if ( mod[ py ][ px ] ) {
						dark++;
					}
					if ( py < size - 1 && px < size - 1 ) {
						var cc = mod[ py ][ px ];
						if ( cc === mod[ py ][ px + 1 ] && cc === mod[ py + 1 ][ px ] && cc === mod[ py + 1 ][ px + 1 ] ) {
							p += 3;
						}
					}
				}
			}
			var total = size * size;
			p += ( Math.ceil( Math.abs( dark * 20 - total * 10 ) / total ) - 1 ) * 10;
			return p;
		}
		var best = 0;
		var low = Infinity;
		for ( var m = 0; m < 8; m++ ) {
			flip( m );
			format( m );
			var pen = penalty();
			if ( pen < low ) {
				low = pen;
				best = m;
			}
			flip( m );
		}
		flip( best );
		format( best );
		return {
			size: size,
			version: ver,
			mask: best,
			dark: function ( x, y ) {
				return mod[ y ][ x ];
			},
		};
	};

	// The code as SVG: dark squares on white with the quiet zone of four modules the standard asks for.
	window.devenziQrSvg = function ( text, px ) {
		var q = window.devenziQr( text );
		if ( ! q ) {
			return '';
		}
		var n = q.size + 8;
		var d = '';
		for ( var y = 0; y < q.size; y++ ) {
			for ( var x = 0; x < q.size; x++ ) {
				if ( q.dark( x, y ) ) {
					d += 'M' + ( x + 4 ) + ' ' + ( y + 4 ) + 'h1v1h-1z';
				}
			}
		}
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + n + ' ' + n + '"' + ( px ? ' width="' + px + '" height="' + px + '"' : '' ) + ' shape-rendering="crispEdges"><rect width="' + n + '" height="' + n + '" fill="#fff"/><path d="' + d + '" fill="#000"/></svg>';
	};
}() );
