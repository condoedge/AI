<?php

declare(strict_types=1);

namespace Condoedge\Ai\Services\ResponseSections;

use Condoedge\Ai\DTOs\PipelineContext;

/**
 * SkillSection - the host's expert knowledge for this question (ai.skills)
 *
 * Prints the skill the turn selected: its instructions, then each selected
 * reference whole. The text is the host's own, written for the assistant, so it is
 * not fenced as retrieved content and carries no citation number.
 *
 * The skill's disclaimer goes under an answer that USES the knowledge, not under every
 * answer the skill was selected for: the composer ends such an answer with USED_MARKER,
 * which takeMarker() removes before anything else reads the answer (the generator reports
 * it as metadata draws_on_skill, AiManager adds the disclaimer from it).
 *
 * Priority: 44 (before the retrieved files at 45 and the data at 50); zero tokens
 * when the turn selected no skill.
 */
class SkillSection extends BaseResponseSection
{
    protected string $name = 'skill';
    protected int $priority = 44;

    /** The composer's mark that its answer draws on the knowledge: a technical token, never shown. */
    public const USED_MARKER = 'FROM_EXPERT_KNOWLEDGE';

    public function shouldInclude(PipelineContext $context, array $options = []): bool
    {
        return !empty($context->skill['references']);
    }

    public function format(PipelineContext $context, array $options = []): string
    {
        $references = $context->skill['references'] ?? [];
        if (empty($references)) {
            return '';
        }

        $output = $this->header('EXPERT KNOWLEDGE');
        $output .= "The application's own reference knowledge on the subject of this question, written for you. "
            . "It is a valid ground for the answer, like the data and the files: explain and reason from it in your own words, "
            . "for this user and their situation, and say so when it does not settle the question. "
            . "It is not a document of the user's: never cite it by number or name it as a file. "
            . "When the user's data is shown below, apply the knowledge to it; figures come from the data, never from an example here. "
            // What the answer does decides, not where it read it: a rule taken from a law text among the files needs the
            // notice as much as one from this knowledge (eval loi-16: 5 of 17 rule answers went out without it).
            . "When your answer states, explains or applies a rule, a delay, an obligation, advice or an interpretation, "
            . "whether you take it from this knowledge or from the files (a law text, an article), even when the figures come from the data, "
            . "end it with a last line holding exactly " . self::USED_MARKER . " and the application then adds its notice; "
            . "leave it out when the answer is where to click, the steps of a screen, what a screen shows, or the figures themselves.\n\n";

        $instructions = trim((string) ($context->skill['instructions'] ?? ''));
        if ($instructions !== '') {
            $output .= "How to use it:\n{$instructions}\n\n";
        }

        foreach ($references as $reference) {
            $output .= "--- {$reference['title']} ---\n\n" . trim((string) $reference['content']) . "\n\n";
        }

        return $output . "---\n\n";
    }

    /**
     * The answer without USED_MARKER, wherever the composer wrote it (its own line, inline,
     * after a placeholder, wrapped in markdown), and whether it was there.
     *
     * @return array{0: string, 1: bool}
     */
    public static function takeMarker(string $answer): array
    {
        $text = preg_replace('/[ \t]*[`*_\[\]]*' . self::USED_MARKER . '[`*_\[\]]*/', '', $answer, -1, $count);
        if ($count === 0) {
            return [$answer, false];
        }

        return [trim((string) preg_replace('/\n[ \t]*\n(?:[ \t]*\n)+/', "\n\n", (string) $text)), true];
    }
}
