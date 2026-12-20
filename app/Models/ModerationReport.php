<?php

namespace App\Models;

use App\Enums\ReportStatus;
use Database\Factories\ModerationReportFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ModerationReport extends Model
{
    /** @use HasFactory<ModerationReportFactory> */
    use HasFactory;

    protected $fillable = [
        'thread_id',
        'comment_id',
        'reported_by',
        'reason',
        'status',
        'reviewed_by',
        'reviewed_at',
        'resolution_note',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReportStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Reported discussion thread (if applicable).
     */
    public function thread(): BelongsTo
    {
        return $this->belongsTo(DiscussionThread::class, 'thread_id')->withTrashed();
    }

    /**
     * Reported comment (if applicable).
     */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'comment_id')->withTrashed();
    }

    /**
     * User who submitted the report.
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    /**
     * Admin who reviewed the report.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Scope: only pending reports.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', ReportStatus::Pending->value);
    }

    /**
     * Scope: filter by report status.
     */
    public function scopeStatus(Builder $query, mixed $status): Builder
    {
        if (empty($status)) {
            return $query;
        }

        $value = $status instanceof ReportStatus ? $status->value : $status;

        return $query->where('status', $value);
    }

    /**
     * Scope: search by reason, reporter name, or reported content.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%' . trim($term) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('reason', 'like', $like);
            $q->orWhereHas('reporter', fn (Builder $rq) => $rq->where('name', 'like', $like));
            $q->orWhereHas('thread', function (Builder $tq) use ($like) {
                $tq->where('title', 'like', $like);
                $tq->orWhere('content', 'like', $like);
            });
            $q->orWhereHas('comment', fn (Builder $cq) => $cq->where('comment', 'like', $like));
        });
    }

    /**
     * Determine whether the report targets a comment or a thread.
     */
    public function targetType(): string
    {
        return $this->comment_id !== null ? 'comment' : 'thread';
    }

    /**
     * Get the author of the reported post.
     */
    public function targetAuthor(): ?User
    {
        if ($this->comment_id !== null) {
            return $this->comment?->user;
        }

        return $this->thread?->user;
    }

    /**
     * Get the full text of the reported post.
     */
    public function targetContent(): string
    {
        if ($this->comment_id !== null) {
            return $this->comment?->comment ?? '[Deleted Comment]';
        }

        return $this->thread?->content ?? '[Deleted Topic]';
    }

    /**
     * Get a short preview snippet of the reported post.
     */
    public function targetSnippet(int $limit = 80): string
    {
        if ($this->comment_id !== null) {
            $text = $this->comment?->comment ?? '[Deleted Comment]';

            return Str::limit(strip_tags($text), $limit);
        }

        $text = $this->thread?->title ?? '[Deleted Topic]';

        return Str::limit(strip_tags($text), $limit);
    }

    /**
     * Status helper checks.
     */
    public function isPending(): bool
    {
        return $this->status === ReportStatus::Pending;
    }

    public function isResolved(): bool
    {
        return $this->status === ReportStatus::Resolved;
    }

    public function isDismissed(): bool
    {
        return $this->status === ReportStatus::Dismissed;
    }

    /**
     * Mark report as resolved by an admin.
     */
    public function markResolved(User $reviewer, ?string $note = null): bool
    {
        return $this->update([
            'status' => ReportStatus::Resolved,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'resolution_note' => $note,
        ]);
    }

    /**
     * Mark report as dismissed by an admin.
     */
    public function markDismissed(User $reviewer, ?string $note = null): bool
    {
        return $this->update([
            'status' => ReportStatus::Dismissed,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'resolution_note' => $note,
        ]);
    }
}
