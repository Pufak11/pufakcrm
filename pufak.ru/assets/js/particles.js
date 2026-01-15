// Продвинутая система частиц
class ParticleSystem {
    constructor(containerId) {
        this.container = document.getElementById(containerId);
        this.particles = [];
        this.colors = [
            'rgba(111, 94, 188, 0.8)',
            'rgba(0, 200, 255, 0.6)',
            'rgba(138, 138, 255, 0.5)',
            'rgba(255, 102, 204, 0.4)'
        ];
        
        if (this.container) {
            this.init();
            this.animate();
        }
    }
    
    init() {
        // Создаем канвас для частиц
        this.canvas = document.createElement('canvas');
        this.ctx = this.canvas.getContext('2d');
        this.canvas.style.cssText = `
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
        `;
        this.container.appendChild(this.canvas);
        
        this.resize();
        window.addEventListener('resize', () => this.resize());
        
        // Создаем частицы
        this.createParticles(100);
    }
    
    resize() {
        this.width = this.container.clientWidth;
        this.height = this.container.clientHeight;
        this.canvas.width = this.width;
        this.canvas.height = this.height;
    }
    
    createParticles(count) {
        for (let i = 0; i < count; i++) {
            this.particles.push({
                x: Math.random() * this.width,
                y: Math.random() * this.height,
                size: Math.random() * 3 + 1,
                speedX: Math.random() * 0.5 - 0.25,
                speedY: Math.random() * 0.5 - 0.25,
                color: this.colors[Math.floor(Math.random() * this.colors.length)],
                opacity: Math.random() * 0.5 + 0.2
            });
        }
    }
    
    animate() {
        this.ctx.clearRect(0, 0, this.width, this.height);
        
        // Обновляем и рисуем частицы
        this.particles.forEach(particle => {
            // Обновление позиции
            particle.x += particle.speedX;
            particle.y += particle.speedY;
            
            // Возврат частиц при выходе за границы
            if (particle.x < 0) particle.x = this.width;
            if (particle.x > this.width) particle.x = 0;
            if (particle.y < 0) particle.y = this.height;
            if (particle.y > this.height) particle.y = 0;
            
            // Рисование частицы
            this.ctx.beginPath();
            this.ctx.arc(particle.x, particle.y, particle.size, 0, Math.PI * 2);
            this.ctx.fillStyle = particle.color.replace('0.8', particle.opacity);
            this.ctx.fill();
            
            // Соединение частиц линиями
            this.connectParticles(particle);
        });
        
        requestAnimationFrame(() => this.animate());
    }
    
    connectParticles(particle) {
        this.particles.forEach(other => {
            const dx = particle.x - other.x;
            const dy = particle.y - other.y;
            const distance = Math.sqrt(dx * dx + dy * dy);
            
            if (distance < 100) {
                this.ctx.beginPath();
                this.ctx.strokeStyle = `rgba(111, 94, 188, ${0.1 * (1 - distance / 100)})`;
                this.ctx.lineWidth = 0.5;
                this.ctx.moveTo(particle.x, particle.y);
                this.ctx.lineTo(other.x, other.y);
                this.ctx.stroke();
            }
        });
    }
}

// Инициализация при загрузке
document.addEventListener('DOMContentLoaded', function() {
    new ParticleSystem('particles');
});