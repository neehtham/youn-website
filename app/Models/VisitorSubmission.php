<?php

namespace App\Models;

use App\Mail\VisitorMessage;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Throwable;

abstract class VisitorSubmission extends Model
{
    protected $fillable = ['name', 'email', 'message', 'locale'];

    protected $attributes = ['status' => 'open'];

    protected function casts(): array
    {
        return ['email_sent_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    public function setResolved(User $actor, bool $resolved): void
    {
        if (! $actor->canEditContent()) {
            throw new AuthorizationException;
        }

        $this->forceFill([
            'status' => $resolved ? 'resolved' : 'open',
            'resolved_by' => $resolved ? $actor->getKey() : null,
            'resolved_at' => $resolved ? now() : null,
        ])->save();
    }

    public function notifyInbox(?string $inbox): void
    {
        if (blank($inbox)) {
            $this->email_error = 'No inbox configured.';
        } else {
            try {
                Mail::to($inbox)->send(new VisitorMessage($this));
                $this->email_sent_at = now();
            } catch (Throwable $exception) {
                $this->email_error = class_basename($exception).': '.mb_substr($exception->getMessage(), 0, 1000);
            }
        }

        $this->save();
    }
}
