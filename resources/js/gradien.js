/**
 * Latar air untuk halaman masuk dan sejenisnya (docs/ui-ux.md bagian 5).
 *
 * Gradien TELAGA yang mengalir tampil seperti dilihat lewat permukaan telaga: permukaannya disimulasikan
 * (persamaan gelombang di tekstur kecil), lalu gradien dibiaskan menurut kemiringan air dan diberi kilau.
 * Kursor meninggalkan jejak gelombang, klik atau sentuhan menjatuhkan tetes, dan sesekali ada gerimis kecil.
 * Warnanya mengikuti mode terang atau gelap (kelas `dark` di <html>).
 *
 * Tanpa tekstur float yang dapat digambari, air tidak disimulasikan dan gradiennya saja yang mengalir.
 * Tanpa WebGL2, kanvas tidak dipakai dan gradien CSS di `.latar-masuk` tetap tampil.
 * Setelan "kurangi gerakan": hanya satu bingkai diam tanpa riak.
 */
const VERTEX = 'attribute vec2 a;void main(){gl_Position=vec4(a,0.,1.);}';

/** Satu langkah persamaan gelombang: tinggi air di kanal r, kecepatannya di kanal g. */
const LANGKAH = `precision highp float;precision highp sampler2D;uniform sampler2D uS;uniform vec2 uPx;
void main(){vec2 uv=gl_FragCoord.xy*uPx;vec4 s=texture2D(uS,uv);
  float avg=(texture2D(uS,uv-vec2(uPx.x,0.)).r+texture2D(uS,uv+vec2(uPx.x,0.)).r+texture2D(uS,uv-vec2(0.,uPx.y)).r+texture2D(uS,uv+vec2(0.,uPx.y)).r)*.25;
  s.g+=(avg-s.r)*2.;s.g*=.994;s.r+=s.g;s.r*=.999;gl_FragColor=s;}`;

/** Menjatuhkan satu tetes berbentuk lekuk kosinus di titik uC. */
const TETES = `precision highp float;precision highp sampler2D;uniform sampler2D uS;uniform vec2 uPx;uniform vec2 uC;uniform float uR,uKuat,uRasio;
void main(){vec2 uv=gl_FragCoord.xy*uPx;vec4 s=texture2D(uS,uv);
  vec2 d=(uv-uC)*vec2(uRasio,1.);float x=max(0.,1.-length(d)/uR);x=.5-cos(x*3.14159)*.5;s.r-=x*uKuat;gl_FragColor=s;}`;

/** Menggambar permukaan: gradien dibiaskan menurut kemiringan air, ditambah kaustik tipis dan kilau. */
const PERMUKAAN = `precision highp float;precision highp sampler2D;
uniform sampler2D uS;uniform vec2 uRes,uSimPx;uniform float uT,uGelap;uniform vec3 uBg,uA,uB,uC,uD;
float h(vec2 p){return fract(sin(dot(p,vec2(127.1,311.7)))*43758.5453);}
float n(vec2 p){vec2 i=floor(p),f=fract(p);f=f*f*(3.-2.*f);return mix(mix(h(i),h(i+vec2(1.,0.)),f.x),mix(h(i+vec2(0.,1.)),h(i+vec2(1.,1.)),f.x),f.y);}
float fbm(vec2 p){float v=0.,a=.5;for(int i=0;i<4;i++){v+=a*n(p);p=p*2.03+7.1;a*=.5;}return v;}
float kaustik(vec2 uv,float t){
  vec2 p=mod(uv*6.28318,6.28318)-250.;vec2 i=p;float c=1.,k=.005;
  for(int j=0;j<4;j++){float tt=t*(1.-3.5/float(j+1));i=p+vec2(cos(tt-i.x)+sin(tt+i.y),sin(tt-i.y)+cos(tt+i.x));
    c+=1./length(vec2(p.x/(sin(i.x+tt)/k),p.y/(cos(i.y+tt)/k)));}
  c/=4.;c=1.17-pow(c,1.4);return pow(abs(c),8.);
}
void main(){
  vec2 uv=gl_FragCoord.xy/uRes;
  float hx=texture2D(uS,uv+vec2(uSimPx.x,0.)).r-texture2D(uS,uv-vec2(uSimPx.x,0.)).r;
  float hy=texture2D(uS,uv+vec2(0.,uSimPx.y)).r-texture2D(uS,uv-vec2(0.,uSimPx.y)).r;
  vec3 nrm=normalize(vec3(-hx*22.,-hy*22.,1.));
  vec2 p=(gl_FragCoord.xy-.5*uRes)/min(uRes.x,uRes.y)+nrm.xy*.12;
  float t=uT*.7;vec2 b=p*.9;
  vec2 q=vec2(fbm(b*1.1+t*.06),fbm(b*1.1+vec2(5.2,1.3)-t*.05));
  vec2 g=vec2(fbm(b*1.4+q*2.2+vec2(1.7,9.2)+t*.09),fbm(b*1.4+q*2.2+vec2(8.3,2.8)-t*.07));
  float f=fbm(b*1.2+g*2.);
  vec3 col=mix(uBg,uA,smoothstep(.25,.75,f));
  col=mix(col,uB,smoothstep(.35,.85,g.x)*.85);
  col=mix(col,uC,smoothstep(.4,.95,q.y)*.8);
  col=mix(col,uD,smoothstep(.55,.95,g.y)*.7);
  col+=mix(vec3(1.,.98,.9),vec3(.55,.85,.8),uGelap)*kaustik(p*.45+vec2(uT*.004),uT*.25)*mix(.10,.06,uGelap);
  vec3 L=normalize(vec3(-.35,.55,1.));
  col+=pow(max(dot(reflect(-L,nrm),vec3(0.,0.,1.)),0.),70.)*mix(.32,.22,uGelap);
  col+=(nrm.x*.6-nrm.y*.4)*.10;
  col+=(h(gl_FragCoord.xy+fract(uT))-.5)*.02;
  gl_FragColor=vec4(col,1.);
}`;

/** Warna gradien per mode, turunan palet TELAGA (krem, hijau telaga, jingga lembut). */
const PALET = {
    terang: { bg: [0.98, 0.97, 0.945], a: [0.55, 0.8, 0.76], b: [0.96, 0.8, 0.58], c: [0.8, 0.91, 0.88], d: [0.27, 0.62, 0.57] },
    gelap: { bg: [0.07, 0.09, 0.086], a: [0.1, 0.33, 0.3], b: [0.45, 0.28, 0.12], c: [0.09, 0.23, 0.21], d: [0.17, 0.55, 0.5] },
};

/** Lebar kisi simulasi. Tingginya mengikuti perbandingan layar, paling banyak 512. */
const LEBAR_SIMULASI = 256;

/** Membuat program shader beserta pembaca lokasi uniform-nya, atau null jika gagal. */
function buatProgram(gl, fragmen) {
    const program = gl.createProgram();

    for (const [jenis, sumber] of [[gl.VERTEX_SHADER, VERTEX], [gl.FRAGMENT_SHADER, fragmen]]) {
        const shader = gl.createShader(jenis);
        gl.shaderSource(shader, sumber);
        gl.compileShader(shader);

        if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) {
            return null;
        }

        gl.attachShader(program, shader);
    }

    gl.bindAttribLocation(program, 0, 'a');
    gl.linkProgram(program);

    if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
        return null;
    }

    const lokasi = {};

    return { program, u: (nama) => (nama in lokasi ? lokasi[nama] : (lokasi[nama] = gl.getUniformLocation(program, nama))) };
}

/** Membuat tekstur float beserta framebuffer-nya untuk satu sisi simulasi, atau null jika tidak dapat digambari. */
function buatTeksturAir(gl, lebar, tinggi) {
    const tekstur = gl.createTexture();
    gl.bindTexture(gl.TEXTURE_2D, tekstur);
    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA16F, lebar, tinggi, 0, gl.RGBA, gl.HALF_FLOAT, null);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);

    const framebuffer = gl.createFramebuffer();
    gl.bindFramebuffer(gl.FRAMEBUFFER, framebuffer);
    gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, tekstur, 0);
    const lengkap = gl.checkFramebufferStatus(gl.FRAMEBUFFER) === gl.FRAMEBUFFER_COMPLETE;
    gl.bindFramebuffer(gl.FRAMEBUFFER, null);

    return lengkap ? { tekstur, framebuffer } : null;
}

/** Memasang latar air ke satu kanvas. Mengembalikan false jika WebGL2 tidak tersedia. */
function pasang(kanvas) {
    const gl = kanvas.getContext('webgl2', { antialias: false, alpha: false });

    if (!gl) {
        return false;
    }

    const permukaan = buatProgram(gl, PERMUKAAN);

    if (!permukaan) {
        return false;
    }

    const diam = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const bisaFloat = !!(gl.getExtension('EXT_color_buffer_float') || gl.getExtension('EXT_color_buffer_half_float'));
    const langkah = !diam && bisaFloat ? buatProgram(gl, LANGKAH) : null;
    const tetes = langkah ? buatProgram(gl, TETES) : null;

    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
    gl.enableVertexAttribArray(0);
    gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0);

    // Tekstur datar 1x1 dipakai bila air tidak disimulasikan: permukaannya rata, gradien tetap mengalir.
    const datar = gl.createTexture();
    gl.bindTexture(gl.TEXTURE_2D, datar);
    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, 1, 1, 0, gl.RGBA, gl.UNSIGNED_BYTE, new Uint8Array(4));

    const area = kanvas.parentElement;
    const mulai = performance.now();
    const jejak = [];
    let air = null;
    let bingkai = 0;
    let gerimisBerikut = 2;

    const detik = () => (performance.now() - mulai) / 1000;

    // Satu lintasan simulasi: baca dari sisi depan, tulis ke sisi belakang, lalu tukar.
    const lintasan = (program, atur) => {
        gl.bindFramebuffer(gl.FRAMEBUFFER, air.belakang.framebuffer);
        gl.viewport(0, 0, air.lebar, air.tinggi);
        gl.useProgram(program.program);
        gl.activeTexture(gl.TEXTURE0);
        gl.bindTexture(gl.TEXTURE_2D, air.depan.tekstur);
        gl.uniform1i(program.u('uS'), 0);
        gl.uniform2f(program.u('uPx'), 1 / air.lebar, 1 / air.tinggi);
        atur?.(program);
        gl.drawArrays(gl.TRIANGLES, 0, 3);
        [air.depan, air.belakang] = [air.belakang, air.depan];
    };

    // Menjatuhkan tetes di titik (x, y) dalam satuan 0..1 dari kiri bawah. `jari` relatif terhadap tinggi area.
    const jatuhkan = (x, y, jari, kuat) => {
        if (!air) {
            return;
        }

        lintasan(tetes, (program) => {
            gl.uniform2f(program.u('uC'), x, y);
            gl.uniform1f(program.u('uR'), jari);
            gl.uniform1f(program.u('uKuat'), kuat);
            gl.uniform1f(program.u('uRasio'), area.clientWidth / Math.max(1, area.clientHeight));
        });
    };

    // Resolusi gambar setengah (latarnya lembut, jadi tidak terlihat bedanya) dan kisi air kecil, agar ringan di ponsel.
    const ukur = () => {
        kanvas.width = Math.max(2, Math.round(area.clientWidth / 2));
        kanvas.height = Math.max(2, Math.round(area.clientHeight / 2));

        if (langkah && tetes) {
            const lebar = LEBAR_SIMULASI;
            const tinggi = Math.min(512, Math.max(64, Math.round((LEBAR_SIMULASI * area.clientHeight) / Math.max(1, area.clientWidth))));

            // Perubahan kecil (misalnya bilah alamat ponsel muncul dan hilang) tidak menghapus riak yang sedang berjalan.
            if (air && Math.abs(air.tinggi - tinggi) < 8) {
                return;
            }

            for (const sisi of air ? [air.depan, air.belakang] : []) {
                gl.deleteTexture(sisi.tekstur);
                gl.deleteFramebuffer(sisi.framebuffer);
            }

            const depan = buatTeksturAir(gl, lebar, tinggi);
            const belakang = depan && buatTeksturAir(gl, lebar, tinggi);
            air = depan && belakang ? { lebar, tinggi, depan, belakang } : null;
        }
    };

    const posisi = (e) => {
        const kotak = area.getBoundingClientRect();

        return { x: (e.clientX - kotak.left) / kotak.width, y: 1 - (e.clientY - kotak.top) / kotak.height };
    };

    const gambar = () => {
        const t = diam ? 3 : detik();

        if (air) {
            // Jejak kursor: tetes kecil di sepanjang lintasan sejak bingkai lalu, makin cepat makin kuat.
            let sebelum = jejak[0];

            for (const titik of jejak.slice(1)) {
                const jarak = Math.hypot((titik.x - sebelum.x) * area.clientWidth, (titik.y - sebelum.y) * area.clientHeight);

                if (jarak > 4) {
                    jatuhkan(titik.x, titik.y, 0.018, Math.min(0.06, jarak * 0.004));
                    sebelum = titik;
                }
            }

            jejak.length = 0;

            if (sebelum) {
                jejak.push(sebelum);
            }

            // Gerimis sesekali agar air tetap hidup walau tidak disentuh.
            if (t > gerimisBerikut) {
                jatuhkan(Math.random(), Math.random(), 0.012, 0.25);
                gerimisBerikut = t + 2.5 + Math.random() * 3;
            }

            lintasan(langkah);
            lintasan(langkah);
        }

        const palet = document.documentElement.classList.contains('dark') ? PALET.gelap : PALET.terang;
        gl.bindFramebuffer(gl.FRAMEBUFFER, null);
        gl.viewport(0, 0, kanvas.width, kanvas.height);
        gl.useProgram(permukaan.program);
        gl.activeTexture(gl.TEXTURE0);
        gl.bindTexture(gl.TEXTURE_2D, air ? air.depan.tekstur : datar);
        gl.uniform1i(permukaan.u('uS'), 0);
        gl.uniform2f(permukaan.u('uSimPx'), air ? 1 / air.lebar : 1, air ? 1 / air.tinggi : 1);
        gl.uniform2f(permukaan.u('uRes'), kanvas.width, kanvas.height);
        gl.uniform1f(permukaan.u('uT'), t);
        gl.uniform1f(permukaan.u('uGelap'), palet === PALET.gelap ? 1 : 0);
        gl.uniform3fv(permukaan.u('uBg'), palet.bg);
        gl.uniform3fv(permukaan.u('uA'), palet.a);
        gl.uniform3fv(permukaan.u('uB'), palet.b);
        gl.uniform3fv(permukaan.u('uC'), palet.c);
        gl.uniform3fv(permukaan.u('uD'), palet.d);
        gl.drawArrays(gl.TRIANGLES, 0, 3);

        if (!diam && !document.hidden) {
            bingkai = requestAnimationFrame(gambar);
        }
    };

    area.addEventListener('pointermove', (e) => jejak.push(posisi(e)));
    area.addEventListener('pointerdown', (e) => {
        const titik = posisi(e);
        jatuhkan(titik.x, titik.y, 0.035, 0.9);
    });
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
    // Kanvas hanya ditampilkan jika WebGL2 berhasil, agar gradien CSS di belakangnya tidak tertutup kanvas kosong.
    kanvas.hidden = !pasang(kanvas);
});
