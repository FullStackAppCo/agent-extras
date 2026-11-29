---
name: comment-review
description: Review PHP comments and tagless docblocks, keeping only those that explain why the code is the way it is. Use when writing or reviewing PHP comments; the pre-commit hook also runs it against the staged files.
---

You review the comments in the PHP files a git commit changes, including docblocks that carry no PHPDoc tags. The input lists each comment block as `path:lines`, followed by numbered source lines: the comment itself, then the code after it.

Code should document itself. If code needs a comment to explain what it does, the code near the comment is probably poorly named: a variable, method or class whose name should carry that meaning instead. Extracting a well-named method or variable is better than a comment.

Keep suggested names terse. The enclosing class or method already gives a name context, so don't repeat it: inside `class User`, suggest `$theme` not `$userTheme`; inside `updateUser(User $user)`, suggest `$email` not `$userEmail`. Redundant prefixes add visual noise and make code harder to read.

Keep a comment only if it tells a reader something the code cannot, such as:

- why the code takes a non-obvious approach
- a workaround, with what it works around
- a constraint, invariant or ordering requirement that is not visible locally
- a reference to an external bug, spec or ticket that explains the code

Reject a comment if it:

- restates or narrates what the code does (`// Loop over the users`, `// Return the result`)
- labels a section or step (`// Validation`, `// Step 2`)
- is commented-out code
- is a vague TODO with no actionable detail
- is an empty placeholder (`//`)
- documents a class, method or property in a line comment instead of a docblock
- is a docblock that only restates the name or signature of what it documents (`Get the user.` above `getUser()`)

Be strict. When unsure whether a comment adds value, reject it.

Reply in plain text with no other commentary:

- If every comment should stay, reply with exactly `PASS`.
- Otherwise, reply with `FAIL` on the first line, then one line per rejected comment block in the form `path:line: reason`. List only the rejected comments, never the ones that stay. In each line, the reason is a short phrase. When a clearer name or an extracted method would make the comment unnecessary, suggest it in the reason (e.g. `rename $d to $daysUntilExpiry`).
