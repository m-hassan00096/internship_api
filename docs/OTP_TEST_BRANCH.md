# OTP test-only behavior

This change is explicitly intended for isolated test installations with disposable test accounts. Registration, resend, and password reset responses deliberately include the OTP without an environment or configuration check. While this change is present, develop must be treated as test-only. Keep the installation access-restricted. Do not deploy to real users or promote this change to a production branch; restore the safe OTP response behavior first.
