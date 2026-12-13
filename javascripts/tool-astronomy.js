/* Browser calculation, approximate Lahiri; no server runtime required. */
window.tbAttachAstronomy = function (formData) {
    const dob = formData.get('field[dob]'), time = formData.get('field[birth_time]');
    if (!dob || !time || !window.Astronomy) return;
    if (!/^\d{4}-\d{2}-\d{2}$/.test(dob) || !/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/.test(time)) return;
    const birth = new Date(dob + 'T' + time + (time.length === 5 ? ':00' : '') + '+05:30');
    if (!Number.isFinite(+birth) || birth > new Date()) return;
    const norm = x => ((x % 360) + 360) % 360;
    function positions(date) {
        const year = date.getUTCFullYear() + (date.getUTCMonth() + 0.5) / 12;
        const ayan = 23.853055 + (year - 2000) * 50.290966 / 3600;
        const p = {};
        for (const body of ['Sun', 'Moon', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn']) {
            const longitude = body === 'Moon' ? ((m) => m.lon ?? m.elon ?? m.longitude)(Astronomy.EclipticGeoMoon(date)) : Astronomy.Ecliptic(Astronomy.GeoVector(body, date, true)).elon;
            if (!Number.isFinite(longitude)) throw Error('Astronomy unavailable');
            p[body] = norm(longitude - ayan);
        }
        return p;
    }
    try { formData.set('astro_facts', JSON.stringify({ birth: birth.toISOString(), natal: positions(birth), transit: positions(new Date()) })); } catch (_) { /* PHP marks unavailable. */ }
};
