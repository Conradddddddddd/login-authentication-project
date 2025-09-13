import sys


def atbash_cipher(text: str) -> str:
    result_chars = []
    for ch in text:
        if 'a' <= ch <= 'z':
            result_chars.append(chr(ord('z') - (ord(ch) - ord('a'))))
        elif 'A' <= ch <= 'Z':
            result_chars.append(chr(ord('Z') - (ord(ch) - ord('A'))))
        else:
            result_chars.append(ch)
    return ''.join(result_chars)


def caesar_cipher(text: str, shift: int = 3) -> str:
    result_chars = []
    shift = shift % 26
    for ch in text:
        if 'a' <= ch <= 'z':
            base = ord('a')
            result_chars.append(chr(base + ((ord(ch) - base + shift) % 26)))
        elif 'A' <= ch <= 'Z':
            base = ord('A')
            result_chars.append(chr(base + ((ord(ch) - base + shift) % 26)))
        else:
            result_chars.append(ch)
    return ''.join(result_chars)


def vigenere_cipher(text: str, key: str) -> str:
    if not key:
        key = "KEY"
    # keep only letters for key
    filtered_key = ''.join(c for c in key if c.isalpha())
    if not filtered_key:
        filtered_key = "KEY"
    key_shifts = [(ord(c.upper()) - ord('A')) for c in filtered_key]
    result_chars = []
    ki = 0
    for ch in text:
        if ch.isalpha():
            shift = key_shifts[ki % len(key_shifts)]
            if 'a' <= ch <= 'z':
                base = ord('a')
                result_chars.append(chr(base + ((ord(ch) - base + shift) % 26)))
            else:
                base = ord('A')
                result_chars.append(chr(base + ((ord(ch) - base + shift) % 26)))
            ki += 1
        else:
            result_chars.append(ch)
    return ''.join(result_chars)


def main() -> None:
    # Usage: dashboard.py <cipher> <plaintext> [key]
    if len(sys.argv) < 3:
        print("Usage: dashboard.py <cipher> <plaintext> [key]")
        return

    cipher = (sys.argv[1] or '').strip().upper()
    plaintext = sys.argv[2]
    key = sys.argv[3] if len(sys.argv) >= 4 else ''

    if cipher == 'ATBASH':
        print(atbash_cipher(plaintext))
    elif cipher == 'CAESAR':
        # key is expected to be an integer shift
        try:
            shift = int(key) if key != '' else 3
        except ValueError:
            shift = 3
        print(caesar_cipher(plaintext, shift))
    elif cipher == 'VIGENERE':
        print(vigenere_cipher(plaintext, key))
    else:
        print('Unknown cipher')


if __name__ == '__main__':
    main()

