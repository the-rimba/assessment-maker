<?php

declare(strict_types=1);

namespace Rimba\AssessmentMaker\Services;

use InvalidArgumentException;

class AssessmentSchemaService
{
    public function fingerprint(array $data): string
    {
        return hash_hmac('sha256', json_encode($data, JSON_THROW_ON_ERROR), app('encrypter')->getKey());
    }

    public function validateTemplate(array $schema): void
    {
        $names = [];
        $hasQuestions = false;
        foreach ($schema as $field) {
            if (! is_array($field) || ! in_array($field['type'] ?? null, ['text', 'textarea', 'image', 'questions'], true) || ! is_array($field['data'] ?? null)) {
                throw new InvalidArgumentException('Invalid assessment type field.');
            }
            $data = $field['data'];
            $name = $data['name'] ?? null;
            if (! is_string($name) || ! preg_match('/^[A-Za-z0-9_-]+$/D', $name) || isset($names[$name])) {
                throw new InvalidArgumentException('Each type field must have a unique, valid name.');
            }
            if (! is_string($data['label'] ?? null) || trim($data['label']) === '') {
                throw new InvalidArgumentException("Field {$name} must have a label.");
            }
            $names[$name] = true;
            $hasQuestions = $hasQuestions || $field['type'] === 'questions';
        }
        if (! $hasQuestions) {
            throw new InvalidArgumentException('An assessment type must contain a questions field.');
        }
    }

    public function validateContent(array $schema, array $content): void
    {
        $this->questions($schema, $content);
    }

    public function score(array $schema, array $content, array $answers): array
    {
        $questions = $this->questions($schema, $content, false);
        if (array_diff(array_keys($answers), array_keys($questions)) !== []) {
            throw new InvalidArgumentException('Answers contain an unknown question.');
        }
        $total = 0;
        $results = [];
        foreach ($questions as $name => $question) {
            $submitted = $answers[$name] ?? null;
            $submitted = is_array($submitted) ? $submitted : [$submitted];
            if ($submitted === [] || count(array_unique($submitted, SORT_REGULAR)) !== count($submitted)) {
                throw new InvalidArgumentException("Select a valid answer for question {$name}.");
            }
            foreach ($submitted as $value) {
                if (! is_string($value) || ! in_array($value, $question['options'], true)) {
                    throw new InvalidArgumentException("Select a valid answer for question {$name}.");
                }
            }
            $correct = $question['correct'];
            sort($submitted);
            sort($correct);
            $isCorrect = $submitted === $correct;
            $total += (int) $isCorrect;
            $results[$name] = ['label' => $question['label'], 'submitted' => $submitted, 'correct' => $correct, 'is_correct' => $isCorrect];
        }

        return ['total' => $total, 'max' => count($questions), 'results' => $results];
    }

    private function questions(array $schema, array $content, bool $validateMedia = true): array
    {
        $this->validateTemplate($schema);
        $questions = [];
        $fields = [];
        foreach ($schema as $field) {
            $data = $field['data'];
            $name = $data['name'];
            $fields[] = $name;
            $value = $content[$name] ?? null;
            if ($field['type'] !== 'questions') {
                if ($field['type'] === 'image') {
                    if ($value !== null && $value !== '') {
                        if ($validateMedia) {
                            app(AssessmentMediaResolver::class)->validateImage($value);
                        }
                    } elseif ($data['required'] ?? false) {
                        throw new InvalidArgumentException("Field {$name} is required.");
                    }
                } else {
                    if ($value !== null && ! is_string($value)) {
                        throw new InvalidArgumentException("Field {$name} must contain text.");
                    }
                    if (($data['required'] ?? false) && (! is_string($value) || trim($value) === '')) {
                        throw new InvalidArgumentException("Field {$name} is required.");
                    }
                }

                continue;
            }
            if (! is_array($value) || $value === []) {
                throw new InvalidArgumentException("Field {$name} must contain questions.");
            }
            foreach ($value as $block) {
                if (! is_array($block) || ($block['type'] ?? null) !== 'quiz' || ! is_array($block['data'] ?? null)) {
                    throw new InvalidArgumentException("Field {$name} contains an invalid question.");
                }
                $question = $block['data'];
                $key = $question['name'] ?? null;
                if (! is_string($key) || ! preg_match('/^[A-Za-z0-9_-]+$/D', $key) || isset($questions[$key])) {
                    throw new InvalidArgumentException('Each question must have a unique, valid name.');
                }
                if (! is_string($question['label'] ?? null) || trim($question['label']) === '') {
                    throw new InvalidArgumentException("Question {$key} must have a label.");
                }
                if ($validateMedia && ($question['image'] ?? null) !== null && ($question['image'] ?? null) !== '') {
                    app(AssessmentMediaResolver::class)->validateImage($question['image']);
                }
                if (! is_array($question['options'] ?? null) || count($question['options']) < 2) {
                    throw new InvalidArgumentException("Question {$key} must have at least two options.");
                }
                $options = [];
                $correct = [];
                foreach ($question['options'] as $option) {
                    $optionData = is_array($option) ? ($option['data'] ?? null) : null;
                    $optionKey = is_array($optionData) ? ($optionData['key'] ?? null) : null;
                    if (! is_string($optionKey) || $optionKey === '' || in_array($optionKey, $options, true)) {
                        throw new InvalidArgumentException("Question {$key} must have unique option keys.");
                    }
                    if (! is_string($optionData['value'] ?? null) || trim($optionData['value']) === '') {
                        throw new InvalidArgumentException("Each option in question {$key} must have a value.");
                    }
                    $options[] = $optionKey;
                    if (($optionData['correct'] ?? false) === true || ($optionData['correct'] ?? null) === 1) {
                        $correct[] = $optionKey;
                    }
                }
                if ($correct === []) {
                    throw new InvalidArgumentException("Question {$key} must have a correct option.");
                }
                $questions[$key] = ['label' => $question['label'], 'options' => $options, 'correct' => $correct];
            }
        }
        if (array_diff(array_keys($content), $fields) !== []) {
            throw new InvalidArgumentException('Assessment content contains an unknown field.');
        }

        return $questions;
    }
}
