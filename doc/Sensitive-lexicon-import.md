# Sensitive-lexicon import record

The production forbidden-word rules were imported from
[konsheng/Sensitive-lexicon](https://github.com/konsheng/Sensitive-lexicon),
pinned to commit `68a595fb24d31bd9f882c081b4252443a69ac57b`.

The import reads every `.txt` file below `Vocabulary/` and `Organized/`, plus
the `words` array from JSON files below `ThirdPartyCompatibleFormats/`. It
excludes blank/comment lines and non-word JSON metadata, then deduplicates by
the same NFC + Unicode case-fold normalization used by the application matcher.
This source revision yielded 102,814 non-empty source entries and 64,014 unique
rules (38,800 duplicate occurrences removed).

Imported rules are active, use `posts` scope, and use `banned` level. This is a
literal-substring blocklist with no contextual classification; the upstream
repository includes broad categories and a general-purpose input-method
dictionary. Administrators should review and prune false positives in the
forbidden-word settings page. The upstream MIT notice is retained at
[`licenses/Sensitive-lexicon-MIT-LICENSE.txt`](licenses/Sensitive-lexicon-MIT-LICENSE.txt).
