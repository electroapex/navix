<?php

/*
|--------------------------------------------------------------------------
| VALIDATOR
|--------------------------------------------------------------------------
| Collects errors field by field. Usage:
|   $v = new Validator($input);
|   $name = $v->text('full_name', 'Full name', 2, 100);
|   if ($v->fails()) { ... $v->firstError() ... }
*/

class Validator
{
    private $input;
    private $errors = [];

    public function __construct($input)
    {
        $this->input = is_array($input) ? $input : [];
    }

    public function text($field, $label, $min = 1, $max = 255, $required = true)
    {
        $value = trim((string) ($this->input[$field] ?? ''));

        if ($value === '') {
            if ($required) {
                $this->errors[$field] = $label . ' is required.';
            }

            return $required ? '' : null;
        }

        $length = mb_strlen($value);

        if ($length < $min || $length > $max) {
            $this->errors[$field] = $label . ' must be between ' . $min . ' and ' . $max . ' characters.';
        }

        return $value;
    }

    public function email($field, $label = 'Email')
    {
        $value = strtolower(trim((string) ($this->input[$field] ?? '')));

        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = 'Please enter a valid ' . strtolower($label) . '.';
        }

        return $value;
    }

    public function phone($field, $label = 'Phone', $required = false)
    {
        $value = trim((string) ($this->input[$field] ?? ''));

        if ($value === '') {
            if ($required) {
                $this->errors[$field] = $label . ' is required.';
            }

            return null;
        }

        if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $value)) {
            $this->errors[$field] = $label . ' must contain only digits, spaces, + or -.';
        }

        return $value;
    }

    public function number($field, $label, $min, $max)
    {
        $value = filter_var($this->input[$field] ?? null, FILTER_VALIDATE_FLOAT);

        if ($value === false || $value < $min || $value > $max) {
            $this->errors[$field] = $label . ' must be between ' . $min . ' and ' . $max . '.';

            return 0;
        }

        return $value;
    }

    public function integer($field, $label, $min = 1, $max = PHP_INT_MAX)
    {
        $value = filter_var($this->input[$field] ?? null, FILTER_VALIDATE_INT);

        if ($value === false || $value < $min || $value > $max) {
            $this->errors[$field] = $label . ' is not valid.';

            return 0;
        }

        return $value;
    }

    public function choice($field, $label, $allowed)
    {
        $value = (string) ($this->input[$field] ?? '');

        if (!in_array($value, $allowed, true)) {
            $this->errors[$field] = 'Please choose a valid ' . strtolower($label) . '.';
        }

        return $value;
    }

    public function password($field, $confirmField = null)
    {
        $value = (string) ($this->input[$field] ?? '');

        if (strlen($value) < User::MIN_PASSWORD) {
            $this->errors[$field] = 'Password must be at least ' . User::MIN_PASSWORD . ' characters.';
        } elseif ($confirmField !== null && $value !== (string) ($this->input[$confirmField] ?? '')) {
            $this->errors[$confirmField] = 'Passwords do not match.';
        }

        return $value;
    }

    public function addError($field, $message)
    {
        $this->errors[$field] = $message;
    }

    public function fails()
    {
        return count($this->errors) > 0;
    }

    public function errors()
    {
        return $this->errors;
    }

    public function firstError()
    {
        foreach ($this->errors as $message) {
            return $message;
        }

        return '';
    }
}
