/* Astronomy Engine browser chart facts. Legacy single and independent prefixed profiles. */
window.tbAttachAstronomy = function(formData) {
    formData.delete('astro_facts');
    if (!window.Astronomy) return;
    const profiles = {};
    const norm = x => ((x % 360) + 360) % 360;
    function positions(date) {
        const year = date.getUTCFullYear() + (date.getUTCMonth() + .5) / 12;
        const ayan = 23.853055 + (year - 2000) * 50.290966 / 3600;
        const p = {};
        for (const body of ['Sun','Moon','Mercury','Venus','Mars','Jupiter','Saturn']) {
            const longitude = body === 'Moon' ? ((m) => m.lon ?? m.elon ?? m.longitude)(Astronomy.EclipticGeoMoon(date)) : Astronomy.Ecliptic(Astronomy.GeoVector(body,date,true)).elon;
            if (!Number.isFinite(longitude)) throw Error('Astronomy unavailable');
            p[body] = norm(longitude - ayan);
        }
        return p;
    }
    const keys = [...new Set(formData.keys())];
    for (const key of keys) {
        const match = /^field\[([a-z][a-z0-9_]{0,40})_dob\]$/.exec(key);
        if (key !== 'field[dob]' && !match) continue;
        const id = match ? match[1] : 'primary';
        if(match && id==='primary') continue;
        const prefix = match ? id + '_' : '';
        const dob = formData.get(key), time = formData.get('field['+prefix+'birth_time]');
        const mode = formData.get('field['+prefix+'birth_time_mode]');
        if (['unknown','approximate'].includes(mode)) continue;
        if (!/^\d{4}-\d{2}-\d{2}$/.test(dob || '') || !/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/.test(time || '')) continue;
        const birth = new Date(dob + 'T' + time + (time.length === 5 ? ':00' : '') + '+05:30');
        if (!Number.isFinite(+birth) || birth > new Date()) continue;
        try { profiles[id] = {birth:birth.toISOString(),natal:positions(birth)}; } catch (_) {}
    }
    if (!Object.keys(profiles).length) return;
    try {
        const transit = positions(new Date());
        const payload = {version:2,profiles,transit,as_of:new Date().toISOString()};
        if (Object.keys(profiles).length === 1 && profiles.primary) Object.assign(payload,profiles.primary);
        formData.set('astro_facts',JSON.stringify(payload));
    } catch (_) {}
};
