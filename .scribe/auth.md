# Authenticating requests

To authenticate requests, include an **`Authorization`** header with the value **`"Bearer {CLERK_SESSION_JWT}"`**.

All authenticated endpoints are marked with a `requires authentication` badge in the documentation below.

أرسل توكن جلسة Clerk في الترويسة <code>Authorization: Bearer ...</code>. الدور والموقع يُقرآن من قاعدة البيانات وليس من التوكن (USR-09).
