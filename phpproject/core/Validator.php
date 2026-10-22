<?php
namespace Core;

class Validator {
    private array $errors = [];

    public function validate(array $data, array $rules): bool {
        $this->errors = [];

        foreach ($rules as $field => $ruleList) {
            $rulesArray = is_string($ruleList) ? explode('|', $ruleList) : $ruleList;
            $value = $data[$field] ?? null;

            foreach ($rulesArray as $rule) {
                if ($rule === 'required' && (empty($value) && $value !== '0' && $value !== 0)) {
                    $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
                } elseif ($rule === 'email' && !empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$field][] = 'A valid email address is required.';
                } elseif ($rule === 'numeric' && !empty($value) && !is_numeric($value)) {
                    $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . ' must be numeric.';
                } elseif (str_starts_with($rule, 'min:') && !empty($value)) {
                    $min = (int)substr($rule, 4);
                    if (is_numeric($value) && (float)$value < $min) {
                        $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . " must be at least {$min}.";
                    } elseif (is_string($value) && strlen($value) < $min) {
                        $this->errors[$field][] = ucfirst(str_replace('_', ' ', $field)) . " must be at least {$min} characters.";
                    }
                }
            }
        }

        return empty($this->errors);
    }

    public function validateFile(array $file, array $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'], int $maxSize = 5242880): ?string {
        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return 'File is required.';
        }

        if ($file['size'] > $maxSize) {
            return 'File exceeds the maximum allowable size of 5MB.';
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExtensions, true)) {
            return 'Invalid file extension. Allowed extensions: ' . implode(', ', $allowedExtensions);
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowedMimes = [
            'image/jpeg', 'image/png', 'image/jpg', 'application/pdf'
        ];
        if (!in_array($mime, $allowedMimes, true)) {
            return 'Invalid file content format.';
        }

        return null;
    }

    public function getErrors(): array {
        return $this->errors;
    }

    public function getFirstError(): ?string {
        foreach ($this->errors as $fieldErrors) {
            return $fieldErrors[0] ?? null;
        }
        return null;
    }
}
