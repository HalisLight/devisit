<?php
declare(strict_types=1);

namespace App\Assistant;

/**
 * Onboarding interview (at most 12 questions), per author. Authors are busy: every question must uncover
 * something his published texts do not show and that changes how we write for him.
 */
final class Interview
{
    public const MAX_QUESTIONS = 12;

    /** Each area once before any area gets a second question. */
    private static function areas(): array
    {
        $me = Author::current();
        return [
            'role' => 'Role and goal: what should he and DeVisIT be known for, whom should his articles reach?',
            'stances' => 'Stances: where does he disagree with common opinions in his field or on doing business in the region, and why?',
            'experience' => 'Formative experience: one (anonymised) situation from a programme, deal or partnership that changed his view.',
            'depth' => "Depth: where is he deep ({$me['depth']}) and where deliberately a generalist?",
            'audience' => 'Reader questions: what do clients, partners and executives keep asking him, and what does he answer?',
            'language' => 'Language: images, comparisons, phrases he likes, and words or tones he would never use.',
            'boundaries' => 'Boundaries: topics, companies, countries or statements that are off-limits (former employers, clients, partners, politics).',
            'outlook' => 'Outlook: which development of the next 2-3 years do organisations in his markets underestimate most?',
        ];
    }

    private const RULES = "- Exactly one open question (no yes/no), answerable in 2-5 sentences, also by voice message.\n"
        . "- Concrete, not abstract: ask for examples, situations, the 'why'. Self-descriptions ('How would you describe yourself?') are forbidden.\n"
        . "- Do not ask what his texts or earlier answers already answer. If an answer left something interesting open, you may follow up once per area.\n"
        . "- Collegial tone between professionals, at most 2 sentences, no praise, no openers like 'Great!'.";

    /** The open question, or the next one, or null when the interview is complete. */
    public static function next(string $channel = 'telegram'): ?array
    {
        $a = ['a' => Author::key()];
        $areas = self::areas();
        $open = Db::one("SELECT * FROM ax_interview WHERE author = :a AND kind = 'onboarding' AND answer IS NULL ORDER BY id LIMIT 1", $a);
        if ($open) {
            return $open;
        }
        $answered = Db::all("SELECT * FROM ax_interview WHERE author = :a AND kind = 'onboarding' AND answer IS NOT NULL ORDER BY id", $a);
        if (count($answered) >= self::MAX_QUESTIONS) {
            return null;
        }
        $covered = array_flip(array_column($answered, 'topic'));
        $uncovered = array_values(array_filter(array_keys($areas), static fn ($a) => !isset($covered[$a])));
        $last = $answered ? $answered[count($answered) - 1] : null;
        $areaList = [];
        foreach ($areas as $k => $v) {
            $areaList[] = "- {$k}" . (isset($covered[$k]) ? ' (covered)' : '') . ": {$v}";
        }

        $r = Ai::ask(Voice::context(), implode("\n\n", array_filter([
            'You are running a get-to-know interview with ' . Author::first() . ' so that future articles really sound like him and reflect his positions. Question ' . (count($answered) + 1) . ' of at most ' . self::MAX_QUESTIONS . '. Write the question in English.',
            "Areas:\n" . implode("\n", $areaList),
            $uncovered ? 'Pick an area that is still open: ' . implode(', ', $uncovered) . '.' : 'All areas are covered; only follow up where an answer left something essential open.',
            $last ? "Last answer (area {$last['topic']}):\nQ: {$last['question']}\nA: {$last['answer']}" : '',
            "Rules for the question:\n" . self::RULES,
        ])), Ai::obj([
            'done' => ['type' => 'boolean', 'description' => 'true only if all areas are covered and more questions would add little'],
            'area' => Ai::enum(array_keys($areas)),
            'question' => Ai::str(),
        ]), 'high', 6000);

        if ($r['done'] && !$uncovered) {
            self::summarizeProfile();
            return null;
        }
        $id = Db::insert('ax_interview', ['author' => Author::key(), 'question' => $r['question'], 'topic' => $r['area'], 'kind' => 'onboarding', 'channel' => $channel, 'asked_at' => Db::now()]);
        return Db::one('SELECT * FROM ax_interview WHERE id = :id', ['id' => $id]);
    }

    /** Store an answer (onboarding or radar) and grow the knowledge graph from it. */
    public static function answer(int $id, string $answer): void
    {
        $q = Db::one('SELECT * FROM ax_interview WHERE id = :id', ['id' => $id]);
        if (!$q) {
            return;
        }
        Db::update('ax_interview', ['answer' => $answer, 'answered_at' => Db::now()], 'id = :id', ['id' => $id]);
        Knowledge::extract($answer, 'Question to ' . Author::first() . ": {$q['question']}", $q['kind'] === 'radar' ? 'radar' : 'interview', $id);
        if ($q['kind'] === 'onboarding') {
            $n = (int) Db::value("SELECT COUNT(*) FROM ax_interview WHERE author = :a AND kind = 'onboarding' AND answer IS NOT NULL", ['a' => Author::key()]);
            // Refresh the profile every few answers so drafts improve during the interview.
            if ($n % 4 === 0 || $n >= self::MAX_QUESTIONS) {
                self::summarizeProfile();
            }
        }
    }

    /** Distil texts, interview and graph into the profile used by every writing call. */
    public static function summarizeProfile(): void
    {
        $p = Ai::ask(Voice::context(), 'Condense everything you know about ' . Author::first() . ' (texts, interview, knowledge graph) into his author profile. Only what is supported, invent nothing. Write in English.', Ai::obj([
            'positioning' => Ai::str(),
            'style_guide' => Ai::str('Concrete, checkable style rules as bullet points'),
            'pillars' => Ai::str('4-6 topic pillars, one sentence of stance each'),
            'no_gos' => Ai::str(),
        ]), 'high');
        Voice::saveProfile($p);
    }

    public static function progress(): array
    {
        return ['answered' => (int) Db::value("SELECT COUNT(*) FROM ax_interview WHERE author = :a AND kind = 'onboarding' AND answer IS NOT NULL", ['a' => Author::key()]), 'max' => self::MAX_QUESTIONS];
    }
}
