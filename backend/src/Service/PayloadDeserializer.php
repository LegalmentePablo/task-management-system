<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class PayloadDeserializer
{
    public function __construct(
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator,
    ) {
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $dto
     *
     * @return array{0: T|null, 1: array<string, list<string>>}
     */
    public function fromRequest(Request $request, string $dto): array
    {
        $body = $request->getContent();
        if ($body === '') {
            $body = '{}';
        }

        try {
            /** @var T $object */
            $object = $this->serializer->deserialize($body, $dto, 'json');
        } catch (\Throwable $e) {
            throw new BadRequestException('Malformed JSON payload.', 0, $e);
        }

        $violations = $this->validator->validate($object);
        if (\count($violations) === 0) {
            return [$object, []];
        }

        $errors = [];
        foreach ($violations as $violation) {
            $field = (string) $violation->getPropertyPath();
            $errors[$field] ??= [];
            $errors[$field][] = (string) $violation->getMessage();
        }

        return [null, $errors];
    }
}
