# Implementation Plan: Review comments

**Spec**: [spec.md](spec.md) | **Date**: 2026-12-26

## Summary

The comment is one more detail of the status change in `star_activities.details`, which is already JSON. No migration, table or dependency is needed.

## Changes

- `ChangeStarStatusRequest`: validates the comment, for the site and the API.
- `ChangeStarStatus`: saves it with the history entry and notifies the author.
- `StarReturned`: the email, next to `StarPublished`.
- `Dashboard/StarController`: gives the page the comment of the last return.
- `Dashboard/Edit.vue`: the window, the notice and the history.
- API documentation and demo content.

## Constitution Check

- **One rule, one place**: the site and the API share the request and the action.
- **Review before publication**: rights and transitions do not change. The comment is written in the same transaction.
- **Behaviour is tested**: `ReviewCommentsTest` and `StarApiTest`.
- **As simple as the need**: a separate table for comments would only be useful for replies.
