<?php
// ============================================================
// app/Validator.php
// Kelas validasi input yang reusable dan chainable
// Penggunaan: $v = new Validator($data); $v->required('field','pesan')->...
// ============================================================

class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    // ── Cek apakah ada error ─────────────────────────────────
    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    // Ambil pesan error pertama sebagai string
    public function firstError(): string
    {
        return reset($this->errors) ?: '';
    }

    // ── Helper internal ──────────────────────────────────────
    private function value(string $field): mixed
    {
        return $this->data[$field] ?? null;
    }

    private function addError(string $field, string $message): static
    {
        // Satu error per field (yang pertama saja)
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    // ── Rules ────────────────────────────────────────────────

    /** Field tidak boleh kosong */
    public function required(string $field, string $message): static
    {
        $val = $this->value($field);
        if ($val === null || $val === '') {
            $this->addError($field, $message);
        }
        return $this;
    }

    /** Harus berupa angka (int atau float) */
    public function numeric(string $field, string $message): static
    {
        $val = $this->value($field);
        if ($val !== null && $val !== '' && !is_numeric($val)) {
            $this->addError($field, $message);
        }
        return $this;
    }

    /** Nilai minimum */
    public function min(string $field, float $min, string $message): static
    {
        $val = $this->value($field);
        if ($val !== null && $val !== '' && is_numeric($val) && (float)$val < $min) {
            $this->addError($field, $message);
        }
        return $this;
    }

    /** Nilai maksimum */
    public function max(string $field, float $max, string $message): static
    {
        $val = $this->value($field);
        if ($val !== null && $val !== '' && is_numeric($val) && (float)$val > $max) {
            $this->addError($field, $message);
        }
        return $this;
    }

    /** Panjang string maksimum */
    public function maxLength(string $field, int $max, string $message): static
    {
        $val = $this->value($field);
        if ($val !== null && mb_strlen((string)$val) > $max) {
            $this->addError($field, $message);
        }
        return $this;
    }

    /** Nilai harus ada dalam daftar yang diizinkan */
    public function in(string $field, array $allowed, string $message): static
    {
        $val = $this->value($field);
        if ($val !== null && $val !== '' && !in_array($val, $allowed, strict: true)) {
            $this->addError($field, $message);
        }
        return $this;
    }

    /** Format tanggal harus valid (Y-m-d) */
    public function date(string $field, string $message): static
    {
        $val = $this->value($field);
        if ($val !== null && $val !== '') {
            $d = DateTime::createFromFormat('Y-m-d', (string)$val);
            if (!$d || $d->format('Y-m-d') !== $val) {
                $this->addError($field, $message);
            }
        }
        return $this;
    }

    /** Tanggal tidak boleh lebih dari hari ini */
    public function notFuture(string $field, string $message): static
    {
        $val = $this->value($field);
        if ($val !== null && $val !== '') {
            $d = DateTime::createFromFormat('Y-m-d', (string)$val);
            if ($d && $d > new DateTime('today')) {
                $this->addError($field, $message);
            }
        }
        return $this;
    }
}
