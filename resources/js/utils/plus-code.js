// Encodeur / décodeur Open Location Code (Plus Code) standard pour "Code unique Map"

const ALPHABET = '23456789CFGHJMPQRVWX';
const BASE = 20;
const SEPARATOR = '+';
const SEPARATOR_POSITION = 8;
const PAIR_CODE_LENGTH = 10;
const GRID_ROWS = 5;
const GRID_COLUMNS = 4;

export function encodePlusCode(latitude, longitude, codeLength = 10) {
    let lat = Math.min(90, Math.max(-90, Number(latitude)));
    let lng = Number(longitude);
    while (lng < -180) lng += 360;
    while (lng >= 180) lng -= 360;

    if (lat === 90) {
        lat -= Math.pow(BASE, Math.floor(codeLength / -2 + 2));
    }

    lat += 90;
    lng += 180;

    let code = '';
    let latDigitVal = 20;
    let lngDigitVal = 20;

    for (let i = 0; i < Math.min(codeLength, PAIR_CODE_LENGTH); i += 2) {
        const latDigit = Math.floor(lat / latDigitVal);
        const lngDigit = Math.floor(lng / lngDigitVal);
        lat -= latDigit * latDigitVal;
        lng -= lngDigit * lngDigitVal;
        code += ALPHABET[latDigit] + ALPHABET[lngDigit];
        latDigitVal /= BASE;
        lngDigitVal /= BASE;
        if (i + 2 === SEPARATOR_POSITION) {
            code += SEPARATOR;
        }
    }

    if (codeLength > PAIR_CODE_LENGTH) {
        let latPlace = 0.000125;
        let lngPlace = 0.000125;
        for (let i = PAIR_CODE_LENGTH; i < codeLength; i++) {
            latPlace /= GRID_ROWS;
            lngPlace /= GRID_COLUMNS;
            const row = Math.min(GRID_ROWS - 1, Math.floor(lat / latPlace));
            const col = Math.min(GRID_COLUMNS - 1, Math.floor(lng / lngPlace));
            lat -= row * latPlace;
            lng -= col * lngPlace;
            code += ALPHABET[row * GRID_COLUMNS + col];
        }
    }

    return code;
}

export function decodePlusCode(rawCode) {
    if (typeof rawCode !== 'string') return null;
    const clean = rawCode.trim().toUpperCase();
    if (clean.indexOf(SEPARATOR) !== SEPARATOR_POSITION) return null;

    const stripped = clean.replace(SEPARATOR, '');
    if (stripped.length < 10 || stripped.length > 15) return null;

    for (const ch of stripped) {
        if (!ALPHABET.includes(ch)) return null;
    }

    let latLo = -90;
    let lngLo = -180;
    let latPlace = 20;
    let lngPlace = 20;

    const pairLen = Math.min(stripped.length, PAIR_CODE_LENGTH);
    for (let i = 0; i < pairLen; i += 2) {
        const latDigit = ALPHABET.indexOf(stripped[i]);
        const lngDigit = ALPHABET.indexOf(stripped[i + 1]);
        latLo += latDigit * latPlace;
        lngLo += lngDigit * lngPlace;
        latPlace /= BASE;
        lngPlace /= BASE;
    }

    let latHeight = latPlace * BASE;
    let lngWidth = lngPlace * BASE;

    if (stripped.length > PAIR_CODE_LENGTH) {
        for (let i = PAIR_CODE_LENGTH; i < stripped.length; i++) {
            const digit = ALPHABET.indexOf(stripped[i]);
            const row = Math.floor(digit / GRID_COLUMNS);
            const col = digit % GRID_COLUMNS;
            latHeight /= GRID_ROWS;
            lngWidth /= GRID_COLUMNS;
            latLo += row * latHeight;
            lngLo += col * lngWidth;
        }
    }

    return {
        latitude: Number((latLo + latHeight / 2).toFixed(7)),
        longitude: Number((lngLo + lngWidth / 2).toFixed(7)),
    };
}
