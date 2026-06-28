export const COUNTRIES = [
  { iso2: "IN", name: "India", dialCode: "91", nationalNumberLengths: [10] },
  { iso2: "PK", name: "Pakistan", dialCode: "92", nationalNumberLengths: [10] },
  { iso2: "BD", name: "Bangladesh", dialCode: "880", nationalNumberLengths: [10] },
  { iso2: "LK", name: "Sri Lanka", dialCode: "94", nationalNumberLengths: [9] },
  { iso2: "NP", name: "Nepal", dialCode: "977", nationalNumberLengths: [10] },
  { iso2: "AE", name: "UAE", dialCode: "971", nationalNumberLengths: [9] },
  { iso2: "SA", name: "Saudi Arabia", dialCode: "966", nationalNumberLengths: [9] },
  { iso2: "GB", name: "United Kingdom", dialCode: "44", nationalNumberLengths: [10] },
  { iso2: "US", name: "United States", dialCode: "1", nationalNumberLengths: [10] },
];

export const DEFAULT_COUNTRY_ISO2 = "IN";

export function getDefaultCountry() {
  return COUNTRIES.find((c) => c.iso2 === DEFAULT_COUNTRY_ISO2) || COUNTRIES[0];
}

export function digitsOnly(value) {
  return String(value || "").replace(/\D/g, "");
}

export function normalizePhoneInput(value) {
  const s = String(value || "").trim();
  if (s.startsWith("+")) {
    return "+" + digitsOnly(s);
  }
  return digitsOnly(s);
}

export function findCountryByDialCode(dialCode) {
  return COUNTRIES.find((c) => c.dialCode === dialCode) || null;
}

export function detectCountryFromE164Like(inputWithPlusDigits) {
  // input: "+<digits>"
  const digits = digitsOnly(inputWithPlusDigits);
  // dial code max length in our list is 3
  for (let len = 1; len <= 3; len += 1) {
    const dc = digits.slice(0, len);
    const country = findCountryByDialCode(dc);
    if (country) {
      const nationalNumber = digits.slice(len);
      return { country, nationalNumber };
    }
  }
  return null;
}

export function getMaxNationalLength(country) {
  if (!country?.nationalNumberLengths?.length) return 15;
  return Math.max(...country.nationalNumberLengths);
}

export function isNationalNumberValid(country, nationalNumber) {
  const n = digitsOnly(nationalNumber);
  if (!country?.nationalNumberLengths?.length) {
    // E.164 allows up to 15 digits total; keep some sane range for national
    return n.length >= 6 && n.length <= 15;
  }
  return country.nationalNumberLengths.includes(n.length);
}

export function toE164(country, nationalNumber) {
  const n = digitsOnly(nationalNumber);
  const dc = digitsOnly(country?.dialCode);
  if (!dc || !n) return "";
  return `+${dc}${n}`;
}

