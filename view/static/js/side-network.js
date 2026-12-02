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
            const count = Math.min(30, Math.max(8, Math.floor((end - start) * height / 18000)));
            for (let i = 0; i < count; i++) {
                points.push({
                    x: start + Math.random() * (end - start),
                    y: Math.random() * height,
                    vx: (Math.random() - .5) * .42,
                    vy: (Math.random() - .5) * .42,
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
            if (p.y < 0 || p.y > height) p.vy *= -1;
            for (let j = i + 1; j < points.length; j++) {
                const q = points[j];
                if (p.start !== q.start) continue;
                const distance = Math.hypot(p.x - q.x, p.y - q.y);
                if (distance > 145) continue;
                ctx.strokeStyle = 'rgba(244,251,255,' + ((1 - distance / 145) * .53).toFixed(3) + ')';
                ctx.lineWidth = .8;
                ctx.beginPath(); ctx.moveTo(p.x, p.y); ctx.lineTo(q.x, q.y); ctx.stroke();
            }
            ctx.fillStyle = p.gold ? '#ffca59' : '#ddf8ff';
            ctx.beginPath(); ctx.arc(p.x, p.y, p.gold ? 2.2 : 1.6, 0, Math.PI * 2); ctx.fill();
        }
        frame = requestAnimationFrame(draw);
    }
    addEventListener('resize', resize, {passive:true});
    addEventListener('pagehide', () => cancelAnimationFrame(frame), {once:true});
    resize(); draw();
})();
