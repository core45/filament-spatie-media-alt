# Security Policy

## Reporting a vulnerability

Please **do not** open a public GitHub issue for a suspected security vulnerability.

Report it privately through GitHub's private security advisories: open the
[Security tab](https://github.com/core45/filament-spatie-media-alt/security) of this repository and use
**"Report a vulnerability"**. The advisory is visible only to you and the maintainers, so you can describe the issue and
share a proof of concept while a fix and a disclosure timeline are agreed.

Please include, where relevant:

- The package version, and the Laravel, Filament, Livewire and spatie/laravel-medialibrary versions.
- Steps to reproduce, or a minimal test case.
- What an attacker can read or change as a result.

## Security design

- **Authorization** is checked when the modal opens (the action is hidden from users who may not edit) and again for
  every media item when the modal is saved. The default is the record's `update` policy when a policy exists. You can
  replace it with `SpatieMediaAlt::authorizeUsing()` or the field's `authorize` argument.
- **Ownership rechecks.** A submitted row is only written when its uuid is in the field's current state, the media
  belongs to the record, sits in the field's collection and passes the field's media filter. Anything else is ignored.
- **Plain text only.** Control characters become spaces, whitespace is collapsed and the text is limited to
  `max_length` characters. The package stores text as typed and does not HTML-encode it.
- **Escaping is the template's job.** `MediaAlt::altAttribute()` returns plain text. Print it with Blade's `{{ }}`,
  never with `{!! !!}`.
- **No lost updates.** Each write runs in a transaction on a locked, freshly read media row, and a row that changed
  since the modal was opened is reported as a conflict instead of being overwritten.
