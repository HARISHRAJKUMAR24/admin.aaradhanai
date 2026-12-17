/* Shared by the customer renderer and optional admin preview. No HTML injection. */
(function () {
    'use strict';
    const effects = ['none','coin','card','glass','orb','ring','cube','heart','gem','tilt'];
    const animations = ['none','fade','scale','slide','float'];
    function apply(block, design = {}) {
        if (!block || block.dataset.tbRendered === '1') return;
        block.dataset.tbRendered = '1';
        block.classList.add('tb3d');
        const effect = effects.includes(design.effect) ? design.effect : 'none';
        const animation = animations.includes(design.animation) ? design.animation : 'none';
        block.dataset.tbEffect = effect;
        block.dataset.tbAnimation = animation;
        const duration = Number(design.animationDuration);
        block.style.setProperty('--tb3-duration', Number.isFinite(duration) ? Math.max(1000,Math.min(12000,duration))+'ms':'3500ms');
        block.style.setProperty('--tb3-loop', design.animationLoop === false ? '1' : 'infinite');
        for (const [property, key] of [['--tb3-bg','background'],['--tb3-accent','borderColor'],['--tb3-gradient','gradientTo']])
            if (/^#[0-9a-f]{6}$/i.test(design[key] || '')) block.style.setProperty(property,design[key]);
        if (design.depth === true || design.depth === 'true') block.classList.add('tb3-depth');
        const valueSize = Number(design.valueSize ?? design.fontSize);
        if (Number.isFinite(valueSize)) block.style.setProperty('--tb3-value-size',Math.max(10,Math.min(96,valueSize))+'px');
        const value = block.querySelector('.result-number,.tb-number,pre');
        const scalar = value && !value.querySelector('*') && value.textContent.trim().length <= 32 && !value.textContent.includes('\n');
        if (scalar && ['coin','orb','ring','cube','heart','gem'].includes(effect)) {
            const stage = document.createElement('div'); stage.className = 'tb3-stage';
            const motion = document.createElement('div'); motion.className = 'tb3-motion';
            const shape = document.createElement('div'); shape.className = 'tb3-shape'; shape.setAttribute('aria-hidden','true');
            const halo = document.createElement('div'); halo.className = 'tb3-orbit'; halo.setAttribute('aria-hidden','true');
            value.parentNode.insertBefore(stage,value);
            value.classList.add('tb3-value');
            stage.append(motion); motion.append(shape,value);
            if (design.orbit === true) stage.append(halo);
            if (design.animatedShadow === true) stage.classList.add('tb3-shadow');
            if (design.rotate3D === true) motion.classList.add('tb3-rotate');
            if (design.sparkle === true) stage.classList.add('tb3-sparkle');
        } else {
            // Long text, tables and lists retain full readability; style their card instead.
            if (effect !== 'none') block.classList.add('tb3-surface');
            if (design.sparkle === true) block.classList.add('tb3-sparkle');
            if (design.animatedShadow === true) block.classList.add('tb3-pulse-shadow');
            if (design.rotate3D === true && scalar) value.classList.add('tb3-rotate');
        }
    }
    window.ToolEffects = {apply, effects: effects.slice()};
})();
