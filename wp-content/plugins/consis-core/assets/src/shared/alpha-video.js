/**
 * Primitivas de video con alfa apilado (mitad superior = color, inferior = máscara),
 * compartidas por el cargador (lottie-loader.js) y widgets que controlan su propio video.
 */

/** Safari/WebKit que no es Chromium (todos los navegadores de iOS lo son). */
export function isWebKitNoChromium() {
  const ua = navigator.userAgent;
  const ios = /iPad|iPhone|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  if (ios) return true;
  return /safari/i.test(ua) && !/chrome|chromium|crios|android|edg|opr|fxios|firefox/i.test(ua);
}

const VERT = 'attribute vec2 p;varying vec2 v;void main(){v=vec2(p.x*.5+.5,.5-p.y*.5);gl_Position=vec4(p,0.,1.);}';
// v.y = 0 arriba. Color: mitad superior; alfa: canal rojo de la mitad inferior.
const FRAG = 'precision mediump float;varying vec2 v;uniform sampler2D t;uniform float h;void main(){'
  + 'float y=clamp(v.y*.5,h,.5-h);'
  + 'vec3 c=texture2D(t,vec2(v.x,y)).rgb;'
  + 'float a=texture2D(t,vec2(v.x,y+.5)).r;'
  + 'gl_FragColor=vec4(c*a,a);}';

/** Renderer WebGL sobre el canvas dado, o null. */
export function glRenderer(canvas) {
  const gl = canvas.getContext('webgl', { premultipliedAlpha: true, alpha: true, antialias: false });
  if (!gl) return null;
  const compile = (type, src) => {
    const sh = gl.createShader(type);
    gl.shaderSource(sh, src);
    gl.compileShader(sh);
    return gl.getShaderParameter(sh, gl.COMPILE_STATUS) ? sh : null;
  };
  const vs = compile(gl.VERTEX_SHADER, VERT);
  const fs = compile(gl.FRAGMENT_SHADER, FRAG);
  if (!vs || !fs) return null;
  const prog = gl.createProgram();
  gl.attachShader(prog, vs);
  gl.attachShader(prog, fs);
  gl.linkProgram(prog);
  if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) return null;
  gl.useProgram(prog);
  gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
  gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
  const loc = gl.getAttribLocation(prog, 'p');
  gl.enableVertexAttribArray(loc);
  gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
  gl.bindTexture(gl.TEXTURE_2D, gl.createTexture());
  gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
  gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
  gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
  gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
  const hLoc = gl.getUniformLocation(prog, 'h');
  const render = (video) => {
    gl.viewport(0, 0, canvas.width, canvas.height);
    gl.uniform1f(hLoc, 0.5 / Math.max(1, video.videoHeight));
    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, video);
    gl.clearColor(0, 0, 0, 0);
    gl.clear(gl.COLOR_BUFFER_BIT);
    gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
  };
  // Libera el contexto (Safari limita ~16 por página): tras esto el canvas no sirve más.
  render.release = () => gl.getExtension('WEBGL_lose_context')?.loseContext();
  return render;
}

/** Respaldo Canvas 2D (getImageData) sobre el canvas dado, o null. */
export function ctx2dRenderer(canvas) {
  const ctx = canvas.getContext('2d', { willReadFrequently: true });
  if (!ctx) return null;
  const mask = document.createElement('canvas');
  const mctx = mask.getContext('2d', { willReadFrequently: true });
  return (video) => {
    const w = canvas.width;
    const h = canvas.height;
    if (mask.width !== w || mask.height !== h) {
      mask.width = w;
      mask.height = h;
    }
    ctx.drawImage(video, 0, 0, w, h, 0, 0, w, h);
    mctx.drawImage(video, 0, h, w, h, 0, 0, w, h);
    const color = ctx.getImageData(0, 0, w, h);
    const alpha = mctx.getImageData(0, 0, w, h).data;
    const d = color.data;
    for (let i = 0; i < d.length; i += 4) d[i + 3] = alpha[i];
    ctx.putImageData(color, 0, 0);
  };
}

/** Añade #t=0.001 para que el navegador muestre el primer fotograma sin reproducir. */
export function withFirstFrame(url) {
  return url.includes('#') ? url : url + '#t=0.001';
}

/**
 * Crea un compositor: WebGL si hay, o Canvas 2D de respaldo (un canvas que tuvo
 * WebGL no admite 2D, por eso se pide uno nuevo con `makeCanvas`).
 * Devuelve { canvas, render, gl } o null.
 */
export function createCompositor(makeCanvas) {
  let canvas = makeCanvas();
  let render = glRenderer(canvas);
  const gl = !!render;
  if (!render) {
    canvas = makeCanvas();
    render = ctx2dRenderer(canvas);
  }
  return render ? { canvas, render, gl } : null;
}

/**
 * Avisa cuando `el` lleva más de `delay` ms fuera de pantalla (onIdle: liberar el
 * contexto WebGL) y cuando vuelve a acercarse (onBack: recrearlo). El margen
 * hace que se recree antes de entrar en pantalla.
 */
export function watchIdle(el, { onIdle, onBack, delay = 2000 }) {
  let timer = 0;
  let idle = false;
  const io = new IntersectionObserver(
    ([entry]) => {
      if (!el.isConnected) {
        clearTimeout(timer);
        io.disconnect();
        return;
      }
      if (entry.isIntersecting) {
        clearTimeout(timer);
        timer = 0;
        if (idle) {
          idle = false;
          onBack();
        }
      } else if (!timer && !idle) {
        timer = setTimeout(() => {
          timer = 0;
          idle = true;
          onIdle();
        }, delay);
      }
    },
    { rootMargin: '200px 0px' },
  );
  io.observe(el);
  return io;
}
