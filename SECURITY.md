# Security policy

## Reporting a weakness

Please do not open a public issue for a security problem.

Report it privately through GitHub: open the repository's **Security** tab and choose **Report a vulnerability**. Say what you found, how to reproduce it, and which version you used.

We will answer within a few working days, keep you informed while we fix it, and credit you in the release notes if you want.

## Supported versions

Security fixes go into the latest release. Please upgrade to it before reporting.

## Keeping your keys safe

- Keep `SMS_GATEWAY_KEY`, `SMS_GATEWAY_SIGNING_SECRET` and `SMS_GATEWAY_WEBHOOK_SECRET` in `.env` only, never in code or in git.
- Use a key made with *Require signed requests*, so a leaked key alone cannot send.
- If a key may have leaked, revoke it on the gateway's **Developers** page and make a new one.
