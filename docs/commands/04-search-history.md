# 04 — Search repository history

Searches all reachable Git history for a literal piece of text. This is useful as a first identification step when checking whether a secret or other sensitive value was committed accidentally.

## Prompts

1. Enter the local repository folder path.
2. Enter the text to search for.

The result displays the total number of non-overlapping instances first, followed by every matching filename and its count. Files that were later deleted are included. Matching is literal and case-sensitive.

The search examines each unique reachable Git blob once, so unchanged content repeated across many commits is not counted repeatedly. This is an identification aid, not a history-removal tool; do not treat a zero result as a complete security review.
