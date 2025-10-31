<?php
declare(strict_types=1);

final class Validator
{
    /**
     * Normalize, validate, and return payload.
     * @param array<string,mixed> $in
     * @return array{
     *   age:int,
     *   gender:string,
     *   primary_diagnosis:string,
     *   scores: array{who5:int,gad2:int,phq2:int,pss4:int}
     * }
     * @throws InvalidArgumentException on validation errors
     */
    public static function validatePayload(array $in): array
    {
        $errors = [];

        $age = self::toInt($in['age'] ?? null);
        if ($age === null || $age < 10 || $age > 100) {
            $errors[] = 'age must be an integer between 10 and 100.';
        }

        $gender = strtolower(trim((string)($in['gender'] ?? '')));
        $allowed = ['female','male','non_binary','prefer_not_to_say'];
        if (!in_array($gender, $allowed, true)) {
            $errors[] = 'gender must be one of: female, male, non_binary, prefer_not_to_say.';
        }

        $pd = trim((string)($in['primary_diagnosis'] ?? ''));
        if ($pd === '' || mb_strlen($pd) < 1 || mb_strlen($pd) > 120) {
            $errors[] = 'primary_diagnosis must be 1–120 characters.';
        }

        $scores = is_array($in['scores'] ?? null) ? $in['scores'] : [];
        $who5 = self::toInt($scores['who5'] ?? null);
        $gad2 = self::toInt($scores['gad2'] ?? null);
        $phq2 = self::toInt($scores['phq2'] ?? null);
        $pss4 = self::toInt($scores['pss4'] ?? null);

        if ($who5 === null || $who5 < 0 || $who5 > 100) $errors[] = 'WHO-5 must be 0–100.';
        if ($gad2 === null || $gad2 < 0 || $gad2 > 6)   $errors[] = 'GAD-2 must be 0–6.';
        if ($phq2 === null || $phq2 < 0 || $phq2 > 6)   $errors[] = 'PHQ-2 must be 0–6.';
        if ($pss4 === null || $pss4 < 0 || $pss4 > 16)  $errors[] = 'PSS-4 must be 0–16.';

        if ($errors) {
            throw new \InvalidArgumentException(implode(' ', $errors));
        }

        return [
            'age' => $age,
            'gender' => $gender,
            'primary_diagnosis' => $pd,
            'scores' => [
                'who5' => $who5,
                'gad2' => $gad2,
                'phq2' => $phq2,
                'pss4' => $pss4,
            ],
        ];
    }

    private static function toInt($v): ?int
    {
        if ($v === null || $v === '') return null;
        if (is_int($v)) return $v;
        if (is_numeric($v)) return (int)$v;
        return null;
    }
}
