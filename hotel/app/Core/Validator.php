<?php
namespace App\Core;

/**
 * Validator – server-side input validation.
 *
 * WHY server-side: Browser validation can be bypassed by disabling
 * JavaScript or crafting a raw HTTP request.  We always validate on the
 * server and treat every incoming value as untrusted.
 *
 * Usage:
 *   $v = new Validator($_POST);
 *   $v->required('name')->name('name')
 *     ->required('email')->email('email')
 *     ->required('password')->password('password');
 *   if ($v->fails()) {
 *       // show $v->errors() to the user
 *   }
 */
class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /** Return trimmed string value for a field. */
    private function val(string $field): string
    {
        return trim((string)($this->data[$field] ?? ''));
    }

    public function required(string $field, string $label = ''): static
    {
        if ($this->val($field) === '') {
            $this->errors[$field] = ($label ?: ucfirst(str_replace('_', ' ', $field))) . ' is required.';
        }
        return $this;
    }

    /**
     * Full name: starts with a letter; letters, spaces, dots, apostrophes
     * and hyphens allowed; total 2-60 characters.
     */
    public function name(string $field): static
    {
        $v = $this->val($field);
        if ($v !== '' && !preg_match("/^[A-Za-z][A-Za-z .'\\-]{1,59}$/u", $v)) {
            $this->errors[$field] = 'Name must be 2-60 characters (letters, spaces, dots, hyphens allowed).';
        }
        return $this;
    }

    public function email(string $field): static
    {
        $v = $this->val($field);
        if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = 'Enter a valid email address.';
        }
        return $this;
    }

    /** Phone: optional leading +, then 7-15 digits. */
    public function phone(string $field): static
    {
        $v = $this->val($field);
        if ($v !== '' && !preg_match('/^\+?[0-9]{7,15}$/', $v)) {
            $this->errors[$field] = 'Phone must be 7–15 digits (optional leading +).';
        }
        return $this;
    }

    /**
     * Password strength: at least 8 characters, one uppercase letter,
     * one lowercase letter, and one digit.
     */
    public function password(string $field): static
    {
        $v = $this->val($field);
        if ($v !== '' && !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9]).{8,}$/', $v)) {
            $this->errors[$field] = 'Password needs 8+ characters with at least one uppercase, lowercase and digit.';
        }
        return $this;
    }

    /** Room number: 3-4 digits with an optional trailing capital letter. */
    public function roomNumber(string $field): static
    {
        $v = $this->val($field);
        if ($v !== '' && !preg_match('/^[0-9]{3,4}[A-Z]?$/', $v)) {
            $this->errors[$field] = 'Room number must look like 101, 1204, or 203A.';
        }
        return $this;
    }

    /** Valid Y-m-d calendar date. */
    public function date(string $field, string $label = ''): static
    {
        $v = $this->val($field);
        if ($v !== '') {
            $d = \DateTime::createFromFormat('Y-m-d', $v);
            if (!$d || $d->format('Y-m-d') !== $v) {
                $this->errors[$field] = ($label ?: ucfirst($field)) . ' must be a valid date (YYYY-MM-DD).';
            }
        }
        return $this;
    }

    /**
     * Validate a check-in / check-out pair:
     *   – check-in must not be in the past
     *   – check-out must be strictly after check-in
     *   – maximum MAX_NIGHTS nights
     */
    public function dateRange(string $inField, string $outField): static
    {
        $in  = $this->val($inField);
        $out = $this->val($outField);

        // Skip if either field already has an error (e.g. invalid format)
        if (isset($this->errors[$inField]) || isset($this->errors[$outField])) {
            return $this;
        }
        if ($in === '' || $out === '') {
            return $this; // caught by required()
        }

        $today = date('Y-m-d');
        if ($in < $today) {
            $this->errors[$inField] = 'Check-in cannot be in the past.';
        } elseif ($out <= $in) {
            $this->errors[$outField] = 'Check-out must be after check-in.';
        } else {
            $n = (new \DateTime($in))->diff(new \DateTime($out))->days;
            if ($n > MAX_NIGHTS) {
                $this->errors[$outField] = 'Maximum stay is ' . MAX_NIGHTS . ' nights.';
            }
        }
        return $this;
    }

    /** Integer in an inclusive range. */
    public function intRange(string $field, int $min, int $max, string $label = ''): static
    {
        $v = $this->val($field);
        if ($v !== '' && (!ctype_digit($v) || (int)$v < $min || (int)$v > $max)) {
            $lbl = $label ?: ucfirst($field);
            $this->errors[$field] = "$lbl must be a whole number between $min and $max.";
        }
        return $this;
    }

    /** Must be a positive decimal number. */
    public function positiveAmount(string $field, string $label = ''): static
    {
        $v = $this->val($field);
        if ($v !== '' && (!is_numeric($v) || (float)$v <= 0)) {
            $this->errors[$field] = ($label ?: ucfirst($field)) . ' must be a positive amount.';
        }
        return $this;
    }

    /** One of a fixed set of allowed values. */
    public function inList(string $field, array $allowed, string $label = ''): static
    {
        $v = $this->val($field);
        if ($v !== '' && !in_array($v, $allowed, true)) {
            $this->errors[$field] = ($label ?: ucfirst($field)) . ' is not a valid option.';
        }
        return $this;
    }

    public function fails(): bool   { return !empty($this->errors); }
    public function passes(): bool  { return empty($this->errors); }
    public function errors(): array { return $this->errors; }

    /** First error for a field, or empty string. */
    public function error(string $field): string { return $this->errors[$field] ?? ''; }

    /** Flat list of all error messages (for displaying at the top of a form). */
    public function allErrors(): array { return array_values($this->errors); }
}
