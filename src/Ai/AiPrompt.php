<?php

declare(strict_types=1);

namespace NestScore\Ai;

defined( 'ABSPATH' ) || exit;

/**
 * Everything one AI call needs, as a value object.
 */
final readonly class AiPrompt {

	public function __construct(
		public string $user,
		public string $system = '',
		public ?string $file_path = null,
		public ?string $mime_type = null,
	) {}

	public function has_file(): bool {
		return null !== $this->file_path && null !== $this->mime_type;
	}
}
