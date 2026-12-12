# Contributing to VeriDesk

Thank you for helping. VeriDesk is MIT-licensed, and contributions of any size are welcome: a new country, a real registry adapter, a rule, a translation, a bug report.

## Getting started
1. Follow "Run it locally" in the [README](README.md).
2. Run `php artisan test`. It needs no network and no API key, because Gemini and the registrar are faked.
3. Make your change with a test, then open a pull request that explains what you changed and why.

## Four rules every change must keep
1. **Code decides the verdict.** The AI may read, plan and choose tools. Verified, Needs review and Mismatch come only from the fixed rules in `app/Agent/Verifier.php`.
2. **Nothing leaves without a person.** The agent can only draft. Sending, approving and rejecting stay behind a human click and are written to the audit log.
3. **Unsure means ask or Needs review.** It never means a silent fix or an automatic rejection.
4. **No real personal data in the repository.** Samples, tests and registry records stay fictional and are marked SPECIMEN.

## Where to start
See "Open source: help it reach more people" in the README for the extension points: registry adapters, countries, document types, rules and languages.
