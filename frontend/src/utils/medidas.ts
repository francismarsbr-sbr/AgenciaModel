/** Formato estándar: altura / busto-cintura-cadera  (ej. 175 / 88-60-90) */

export interface MedidasParts {
  altura: string;
  busto: string;
  cintura: string;
  cadera: string;
}

export function parseMedidas(value?: string | null): MedidasParts {
  const empty = { altura: '', busto: '', cintura: '', cadera: '' };
  if (!value?.trim()) return empty;

  const match = value.trim().match(
    /^(\d+(?:\.\d+)?m?)\s*[\/\-]\s*(\d+(?:\.\d+)?)\s*-\s*(\d+(?:\.\d+)?)\s*-\s*(\d+(?:\.\d+)?)$/i
  );

  if (!match) return empty;

  return {
    altura: match[1],
    busto: match[2],
    cintura: match[3],
    cadera: match[4],
  };
}

export function formatMedidas(parts: MedidasParts): string | null {
  const { altura, busto, cintura, cadera } = parts;
  if (!altura && !busto && !cintura && !cadera) return null;
  if (!altura || !busto || !cintura || !cadera) return null;
  return `${altura.trim()} / ${busto.trim()}-${cintura.trim()}-${cadera.trim()}`;
}

export const MEDIDAS_HELP =
  'Orden: altura, busto/pecho, cintura y cadera. Ejemplo: 175 / 88-60-90';
