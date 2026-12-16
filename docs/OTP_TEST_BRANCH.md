# Isolated OTP test branch

This branch is only for disposable testing environments with synthetic accounts. Registration, resend, and password reset responses deliberately include the OTP without an environment or configuration check. Do not deploy it with real user data, and do not merge it into develop or any production branch. Keep the test installation access-restricted. Use develop for real deployments.
