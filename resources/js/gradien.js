/**
 * Latar gradien mengalir untuk halaman masuk dan sejenisnya (docs/ui-ux.md bagian 5).
 *
 * Gambar dibuat shader WebGL di <canvas data-gradien>. Gradien mengembang di dekat kursor dan
 * beriak saat diklik. Warnanya mengikuti mode terang atau gelap (kelas `dark` di <html>).
 * Tanpa WebGL, kanvas tidak dipakai dan gradien CSS di `.latar-masuk` tetap tampil.
 * Setelan "kurangi gerakan": hanya satu bingkai diam yang digambar.
 */
const VERTEX = 'attribute vec2 a;void main(){gl_Position=vec4(a,0.,1.);}';

const FRAGMENT = `precision highp float;
uniform vec2 uRes; uniform float uT; uniform vec2 uM; uniform vec3 uK; uniform vec3 uBg,uA,uB,uC,uD;
float h(vec2 p){return fract(sin(dot(p,vec2(127.1,311.7)))*43758.5453);}
float n(vec2 p){vec2 i=floor(p),f=fract(p);f=f*f*(3.-2.*f);return mix(mix(h(i),h(i+vec2(1.,0.)),f.x),mix(h(i+vec2(0.,1.)),h(i+vec2(1.,1.)),f.x),f.y);}
float fbm(vec2 p){float v=0.,a=.5;for(int i=0;i<4;i++){v+=a*n(p);p=p*2.03+7.1;a*=.5;}return v;}
void main(){
  float s=min(uRes.x,uRes.y);
  vec2 p=(gl_FragCoord.xy-.5*uRes)/s;
  vec2 m=(uM*uRes-.5*uRes)/s;
  vec2 d=p-m; float r=length(d);
  p+=d/(r+.12)*.16*exp(-r*r*5.);
  vec2 c=(uK.xy*uRes-.5*uRes)/s; float rc=length(p-c); float ring=uK.z*.9;
  float w=sin((rc-ring)*20.)*exp(-abs(rc-ring)*7.)*exp(-uK.z*1.4)*step(uK.z,3.);
  p+=normalize(p-c+1e-4)*w*.07;
  float t=uT;
  vec2 q=vec2(fbm(p*1.1+t*.06),fbm(p*1.1+vec2(5.2,1.3)-t*.05));
  vec2 g=vec2(fbm(p*1.4+q*2.2+vec2(1.7,9.2)+t*.09),fbm(p*1.4+q*2.2+vec2(8.3,2.8)-t*.07));
  float f=fbm(p*1.2+g*2.);
  vec3 col=mix(uBg,uA,smoothstep(.25,.75,f));
  col=mix(col,uB,smoothstep(.35,.85,g.x)*.85);
  col=mix(col,uC,smoothstep(.4,.95,q.y)*.8);
  col=mix(col,uD,smoothstep(.55,.95,g.y)*.7);
  col+=w*.05+exp(-r*r*14.)*.05;
  col+=(h(gl_FragCoord.xy+fract(t))-.5)*.025;
  gl_FragColor=vec4(col,1.);
}`;

/** Warna gradien per mode, turunan palet TELAGA (krem, hijau telaga, jingga lembut). */
const PALET = {
    terang: { bg: [0.98, 0.97, 0.945], a: [0.55, 0.8, 0.76], b: [0.96, 0.8, 0.58], c: [0.8, 0.91, 0.88], d: [0.27, 0.62, 0.57] },
    gelap: { bg: [0.07, 0.09, 0.086], a: [0.1, 0.33, 0.3], b: [0.45, 0.28, 0.12], c: [0.09, 0.23, 0.21], d: [0.17, 0.55, 0.5] },
};

/** Membuat satu shader, atau null jika gagal dikompilasi. */
function buatShader(gl, jenis, sumber) {
    const shader = gl.createShader(jenis);
    gl.shaderSource(shader, sumber);
    gl.compileShader(shader);

    return gl.getShaderParameter(shader, gl.COMPILE_STATUS) ? shader : null;
}

/** Memasang gradien ke satu kanvas. Mengembalikan false jika WebGL tidak tersedia. */
function pasang(kanvas) {
    const gl = kanvas.getContext('webgl', { antialias: false, alpha: false });

    if (!gl) {
        return false;
    }

    const vs = buatShader(gl, gl.VERTEX_SHADER, VERTEX);
    const fs = buatShader(gl, gl.FRAGMENT_SHADER, FRAGMENT);

    if (!vs || !fs) {
        return false;
    }

    const program = gl.createProgram();
    gl.attachShader(program, vs);
    gl.attachShader(program, fs);
    gl.linkProgram(program);

    if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
        return false;
    }

    gl.useProgram(program);
    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);

    const lokasi = gl.getAttribLocation(program, 'a');
    gl.enableVertexAttribArray(lokasi);
    gl.vertexAttribPointer(lokasi, 2, gl.FLOAT, false, 0, 0);

    const U = (nama) => gl.getUniformLocation(program, nama);
    const diam = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const area = kanvas.parentElement;
    const kursor = { x: 0.5, y: 0.5 };
    const halus = { x: 0.5, y: 0.5 };
    const klik = { x: 0.5, y: 0.5, t0: -10 };
    const mulai = performance.now();
    let bingkai = 0;

    // Resolusi setengah: gradien kabur, jadi tidak terlihat bedanya, dan jauh lebih ringan di ponsel.
    const ukur = () => {
        kanvas.width = Math.max(2, Math.round(area.clientWidth / 2));
        kanvas.height = Math.max(2, Math.round(area.clientHeight / 2));
        gl.viewport(0, 0, kanvas.width, kanvas.height);
    };

    const posisi = (e) => {
        const kotak = area.getBoundingClientRect();

        return { x: (e.clientX - kotak.left) / kotak.width, y: 1 - (e.clientY - kotak.top) / kotak.height };
    };

    const gambar = () => {
        const t = diam ? 3 : (performance.now() - mulai) / 1000;
        halus.x += (kursor.x - halus.x) * 0.08;
        halus.y += (kursor.y - halus.y) * 0.08;
        const palet = document.documentElement.classList.contains('dark') ? PALET.gelap : PALET.terang;

        gl.uniform2f(U('uRes'), kanvas.width, kanvas.height);
        gl.uniform1f(U('uT'), t);
        gl.uniform2f(U('uM'), halus.x, halus.y);
        gl.uniform3f(U('uK'), klik.x, klik.y, Math.max(0, t - klik.t0));
        gl.uniform3fv(U('uBg'), palet.bg);
        gl.uniform3fv(U('uA'), palet.a);
        gl.uniform3fv(U('uB'), palet.b);
        gl.uniform3fv(U('uC'), palet.c);
        gl.uniform3fv(U('uD'), palet.d);
        gl.drawArrays(gl.TRIANGLES, 0, 3);

        if (!diam && !document.hidden) {
            bingkai = requestAnimationFrame(gambar);
        }
    };

    area.addEventListener('pointermove', (e) => Object.assign(kursor, posisi(e)));
    area.addEventListener('pointerdown', (e) => Object.assign(klik, posisi(e), { t0: (performance.now() - mulai) / 1000 }));
    window.addEventListener('resize', () => {
        ukur();

        if (diam) {
            gambar();
        }
    });
    // Berhenti saat tab tersembunyi, lanjut saat terlihat lagi.
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && !diam) {
            cancelAnimationFrame(bingkai);
            bingkai = requestAnimationFrame(gambar);
        }
    });
    // Mode diganti dengan "kurangi gerakan" aktif: gambar ulang satu bingkai dengan warna baru.
    new MutationObserver(() => diam && gambar()).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

    ukur();
    gambar();

    return true;
}

document.querySelectorAll('canvas[data-gradien]').forEach((kanvas) => {
    // Kanvas hanya ditampilkan jika WebGL berhasil, agar gradien CSS di belakangnya tidak tertutup kanvas kosong.
    kanvas.hidden = !pasang(kanvas);
});
