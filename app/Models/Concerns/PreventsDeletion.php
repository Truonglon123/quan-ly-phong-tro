<?php

namespace App\Models\Concerns;

trait PreventsDeletion
{
    /**
     * Các bản ghi liên quan đang chặn việc xóa: nhãn => số lượng.
     *
     * @return array<string, int>
     */
    abstract protected function deletionBlockers(): array;

    public function deletionSubject(): string
    {
        return class_basename($this) . ' #' . $this->getKey();
    }

    public function deletionBlockedReason(): ?string
    {
        $blockers = array_filter($this->deletionBlockers());

        if ($blockers === []) {
            return null;
        }

        $parts = collect($blockers)
            ->map(fn($count, $label) => "{$count} {$label}")
            ->implode(', ');

        $reason = "Không thể xóa {$this->deletionSubject()} vì còn {$parts}. Hãy xử lý các bản ghi này trước.";

        if (collect(array_keys($blockers))->contains(fn($label) => str_contains($label, 'thùng rác'))) {
            $reason .= ' Các bản ghi trong thùng rác cũng phải được xóa vĩnh viễn trước.';
        }

        return $reason;
    }
}
