(() => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const canvas = document.createElement('canvas');
    canvas.setAttribute('aria-hidden', 'true');
    Object.assign(canvas.style, {
        position: 'fixed', inset: '0', width: '100%', height: '100%',
        pointerEvents: 'none', zIndex: '0'
    });
    document.body.prepend(canvas);
    const ctx = canvas.getContext('2d');
    if (!ctx) return;
    let zones = [], points = [], width = 0, height = 0, frame = 0;
    function resize() {
        width = innerWidth;
        height = innerHeight;
        const scale = Math.min(devicePixelRatio || 1, 2);
        canvas.width = Math.round(width * scale);
        canvas.height = Math.round(height * scale);
        ctx.setTransform(scale, 0, 0, scale, 0, 0);
        const content = document.querySelector('.page, .body_body');
        const rect = content ? content.getBoundingClientRect() : {left: width / 2 - 315, right: width / 2 + 315};
        zones = [[0, Math.max(0, rect.left)], [Math.min(width, rect.right), width]].filter(z => z[1] - z[0] > 100);
        points = [];
        for (const [start, end] of zones) {
            const count = Math.min(38, Math.max(10, Math.floor((end - start) * height / 14000)));
            for (let i = 0; i < count; i++) {
                points.push({
                    x: start + Math.random() * (end - start),
                    y: Math.random() * height,
                    vx: (Math.random() - .5) * .3,
                    vy: -.45 - Math.random() * .65,
                    start, end,
                    gold: Math.random() > .7
                });
            }
        }
    }
    function draw() {
        if (document.hidden) { frame = requestAnimationFrame(draw); return; }
        ctx.clearRect(0, 0, width, height);
        for (let i = 0; i < points.length; i++) {
            const p = points[i];
            p.x += p.vx; p.y += p.vy;
            if (p.x < p.start || p.x > p.end) p.vx *= -1;
            if (p.y < -12) {
                p.y = height + 12;
                p.x = p.start + Math.random() * (p.end - p.start);
            }
            for (let j = i + 1; j < points.length; j++) {
                const q = points[j];
                if (p.start !== q.start) continue;
                const distance = Math.hypot(p.x - q.x, p.y - q.y);
                if (distance > 165) continue;
                ctx.strokeStyle = 'rgba(255,248,223,' + ((1 - distance / 165) * .85).toFixed(3) + ')';
                ctx.lineWidth = 1.25;
                ctx.beginPath(); ctx.moveTo(p.x, p.y); ctx.lineTo(q.x, q.y); ctx.stroke();
            }
            ctx.fillStyle = p.gold ? '#ffd05b' : '#f4fbff';
            ctx.beginPath(); ctx.arc(p.x, p.y, p.gold ? 2.8 : 2.1, 0, Math.PI * 2); ctx.fill();
        }
        frame = requestAnimationFrame(draw);
    }
    addEventListener('resize', resize, {passive:true});
    addEventListener('pagehide', () => cancelAnimationFrame(frame), {once:true});
    resize(); draw();
})();
