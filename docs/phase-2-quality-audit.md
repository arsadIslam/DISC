# PersonaLab Phase 2.1 result engine quality audit

## Baseline and scope

The baseline suite passed **60 tests and 725 assertions** on PHP 8.3.37, Laravel 13.46.0 and PHPUnit 12.5.48. The review covered all six existing assessment services, the question bank, the profile, behavior and advice configuration, the SVG result, session routes, and the existing tests. All simulation, fixture and browser inputs were synthetic.

The audit compared the live bank with the original 20 prompts, 80 option texts and their 80 dimension assignments. Assessment and scoring versions remain **1.0**. The audit corrects how some evidence is described and how duplicate advice is grouped. Proposed changes to prompts, mappings and classification thresholds are listed separately.

## Exhaustive score distributions

The test submitted one complete synthetic response set for each non-negative D/I/S/C combination totaling 20 and rendered the actual Blade SVG for each result. It checked exact raw counts and percentages, profile precedence, leading and secondary eligibility, ties, all four plotted vertices, and the 35–305 coordinate bounds. The check used a separate score-grouping calculation for the expected profile.

| Classification | Verified distributions |
| --- | ---: |
| Even | 19 |
| Tied | 112 |
| Mixed | 204 |
| Leading | 1,436 |
| **Total** | **1,771** |

Even spread takes precedence over a top tie. Tied top dimensions all appear, and a mixed outcome includes all dimensions tied at the runner-up level. A secondary tendency requires a unique runner-up with at least four responses in the leading classification. The displayed sequence for tied dimensions follows the chart's D/I/S/C order.

## Reproducible simulation

```sh
php artisan assessment:audit --samples=10000 --seed=42
php artisan assessment:audit --samples=10000 --seed=42 --json
```

The local/testing Artisan command draws each answer uniformly from the four configured options for its question using a seeded PHP MT19937 generator. That distribution is a test input, rather than a population estimate. All samples went through the full result builder. The audit separately matched extracted signals and output evidence to the selected options, checked advice eligibility and practice grouping, and matched every exercise and its content to the selected advice.

| Measure | Before fixes | After fixes |
| --- | ---: | ---: |
| Generated and valid results | 10,000 | 10,000 |
| Even | 1,592 | 1,592 |
| Tied | 1,362 | 1,362 |
| Mixed | 2,155 | 2,155 |
| Leading | 4,891 | 4,891 |
| Exceptions / invalid results | 0 / 0 | 0 / 0 |
| Average recommendations | 5.9999 | 5.9990 |
| Minimum / maximum recommendations | 5 / 6 | 4 / 6 |
| Results with zero recommendations | 0 | 0 |
| Results with four / five / six recommendations | 0 / 1 / 9,999 | 1 / 8 / 9,991 |
| Advice rules eligible at least once | 48 / 48 | 48 / 48 |
| Advice rules shown at least once | 44 / 48 | 45 / 48 |
| Behavioral signals observed | 33 / 33 | 33 / 33 |
| Results with three exercises | 10,000 | 10,000 |
| Growth exercises produced / source rules used | 30,000 / 36 | 30,000 / 36 |

The first final run took **1,624.00 ms** including audit checks, of which **588.82 ms** was spent inside the result builder. The repeat took **1,640.60 ms** total and **593.30 ms** in the result builder. Peak PHP allocated memory was **26 MiB** for both runs on arm64 macOS. These are local measurements and exclude browser rendering and session I/O.

The two final runs produced identical counts and the same SHA-256 digest of the synthetic input and output sequence, `0daa45f79236fe37049fa9351944ee4d83d0479b4fb2f2b184e773a89f32d925`. The deliberate limited-evidence fixture produced one recommendation and one exercise. The existing insufficient-evidence unit case also returns an empty plan when given just one supported question.

## Advice reachability and coverage

The audit checked each rule's required and conflicting signals, required contexts, and minimum number of distinct supporting questions. An exact eligibility check explored every relevant combination of signal coverage and qualifying question count, with one accepted option per question. All 48 rules can satisfy their eligibility conditions. Selection also depends on the practice grouping, priority, evidence count, and six-item limit.

- **Sampled but never displayed after fixes.** `decision_reversible_trial` qualified 623 times, `conflict_name_decision_owner` qualified 2,032 times, and `team_timebox_support` qualified 8,053 times.
- **Structurally shadowed.** `conflict_name_decision_owner` requires Q17's decisive option, which also supplies initiative. Its two-question minimum therefore requires a second initiative answer. This always enables the higher-priority `lead_clarify_owners` in the same practice. `team_timebox_support` is likewise the lower-priority duplicate of `team_name_your_need` for identical eligibility. Keep the 48 entries reviewable and seek approval to retire or redesign intentionally shadowed rules.
- **Rare but reachable.** The complete synthetic sequence `SDSDCIIDSSCCDISSSDDS` displays `decision_reversible_trial` through the actual result builder. The other two baseline-only misses now appear three times for `lead_choose_one_first_step` and six times for `comm_note_the_decision`.
- **Coverage skew.** `team_name_your_need` appears in 8,053 samples, followed by `lead_clarify_owners` in 5,477 and `work_quality_buffer` in 4,504. Repeated teamwork signals and the ranking cap matter more here than a rule's bare eligibility. Eligibility and display rates should remain separate when considering changes.

### Individual rule review

Counts are per 10,000 assessments. The growth column counts times the rule supplied an exercise. Review notes indicate the practical purpose or a limitation of each rule.

| Rule | Before shown | Eligible | Shown | Growth | Review |
| --- | ---: | ---: | ---: | ---: | --- |
| `decision_assumption_check` | 153 | 179 | 153 | 11 | Concrete assumption check. Considered-choice evidence suppresses the broad rule. |
| `decision_reversible_trial` | 0 | 623 | 0 | 0 | Small reversible commitment. Rare by rank and reachable in a targeted fixture. |
| `decision_deadline_and_stakes` | 1,125 | 1,125 | 1,125 | 1,125 | Q19 comparison plus a separate time-pressured choice supports different checks by stakes. |
| `decision_choose_criteria` | 387 | 4,707 | 410 | 6 | Two comparison criteria give a bounded action to users who selected evaluation choices. |
| `decision_get_input` | 260 | 605 | 260 | 5 | Q2 and Q19 discussion choices support asking someone for a distinct piece of information. |
| `decision_name_impact` | 173 | 591 | 173 | 1 | Q2 and Q19 impact choices support checking one effect with an affected person. |
| `lead_clarify_owners` | 5,477 | 5,477 | 5,477 | 5,237 | Confirm responsibility. Shares the ownership practice with two narrower variants. |
| `lead_invite_approaches` | 255 | 6,945 | 263 | 0 | Initiative plus idea-sharing supports asking for a second approach. Grouped with viewpoint advice. |
| `lead_define_checkpoint` | 1,243 | 4,773 | 1,243 | 9 | A checkable deliverable fits progress and goal choices. Q12 and Q18 are indirect evidence. |
| `lead_choose_one_first_step` | 0 | 5,477 | 3 | 0 | A time-boxed step is practical. Copy now says more than one response instead of implying frequency. |
| `lead_name_each_contribution` | 3,214 | 4,617 | 3,214 | 123 | Specific recognition fits encouragement choices. Q18 reflects desired recognition. |
| `lead_match_strength_to_task` | 30 | 6,972 | 61 | 0 | A supported handoff combines initiative and encouragement. The action invites a volunteer. |
| `comm_point_and_request` | 790 | 1,612 | 790 | 347 | A concrete request fits direct feedback, helping or disagreement choices. |
| `comm_open_question` | 2,778 | 3,716 | 2,778 | 588 | An open question fits idea-sharing. The wording avoids assuming poor listening. |
| `comm_reflect_before_reply` | 2,423 | 3,611 | 2,423 | 140 | A restatement fits considerate conversation. Grouped with conflict summarizing to avoid repetition. |
| `comm_feedback_example` | 628 | 1,618 | 628 | 5 | One observable example fits specific communication. A useful exercise when the source concerns receiving feedback. |
| `comm_note_the_decision` | 0 | 4,407 | 6 | 0 | A written recap combines idea sharing and specificity. Distinct context from a work handoff with the same practice. |
| `comm_ask_preferred_feedback` | 104 | 4,178 | 112 | 0 | An optional format question fits considerate and specific preferences. Some settings involve helping rather than formal feedback. |
| `conflict_name_request` | 816 | 816 | 816 | 816 | Anchored to a direct disagreement at Q6 and an additional question. The combined-context rule can supersede it. |
| `conflict_shared_goal` | 661 | 661 | 661 | 661 | Both disagreement and stalled-team evidence support looking for a common objective. |
| `conflict_check_the_facts` | 953 | 1,102 | 953 | 916 | Q6 factual disagreement plus specific communication supports separating observation from interpretation. |
| `conflict_summarize_first` | 1,930 | 1,932 | 1,930 | 1,203 | Q6 discussion plus idea sharing supports hearing the other view. Grouped with reflective listening. |
| `conflict_name_decision_owner` | 0 | 2,032 | 0 | 0 | Q17-specific ownership advice is always shadowed by the more broadly eligible ownership rule. |
| `conflict_combine_direct_and_listening` | 653 | 653 | 653 | 653 | Explicit Q6 and Q17 contexts support combining approaches without calling them inconsistent. |
| `team_name_your_need` | 8,053 | 8,053 | 8,053 | 7,715 | Specific offer and needs. Useful, but an unusually broad teamwork source pool drives high coverage. |
| `team_confirm_roles` | 1,257 | 3,685 | 1,257 | 38 | Clarify roles around a deliverable. Grouped with other ownership advice. |
| `team_handoff_recap` | 1,030 | 7,243 | 1,057 | 10 | A concrete handoff combines cooperation and coordination. Grouped with written recap practice. |
| `team_collect_ideas` | 2,888 | 4,652 | 2,888 | 748 | Gather contributions before evaluating options. Grouped with other invitations to offer a view. |
| `team_timebox_support` | 68 | 8,053 | 0 | 0 | The same answers qualified for two offers with a boundary. Grouping now displays the higher-priority one. |
| `team_check_support_fit` | 11 | 7,811 | 42 | 0 | Ask whether someone wants listening or concrete help. Grouped with the blocker question practice. |
| `adapt_small_trial` | 442 | 442 | 442 | 442 | Q8 and Q11 support a low-risk trial. Gradual-adjustment evidence excludes this version. |
| `adapt_learning_question` | 2,150 | 2,244 | 2,150 | 349 | A trial with an observation to check complements a bounded experiment. The copy now covers both research and diagnosis. |
| `adapt_split_the_change` | 1,504 | 1,508 | 1,504 | 738 | Trying one first step while retaining a routine overlaps the anchor rule when both qualify. Grouped. |
| `adapt_keep_one_anchor` | 458 | 4,259 | 371 | 4 | A stability-plus-change suggestion can still appear when the stronger two-question gradual rule is ineligible. |
| `adapt_check_new_constraints` | 442 | 618 | 442 | 19 | Q4 and Q8 consultation choices support asking for one specific changed constraint. |
| `adapt_compare_before_after` | 1,561 | 1,588 | 1,561 | 1,504 | Investigating a cause supports a concrete before-and-after comparison. Shares observation practice with factual disagreement. |
| `pressure_choose_first_deliverable` | 562 | 652 | 562 | 61 | Q2 and Q10 fast choices support agreeing on the essential deliverable. Careful pressure evidence excludes the broad rule. |
| `pressure_check_one_detail` | 1,003 | 3,480 | 1,003 | 36 | Speed and quality evidence support a narrow final check. Grouped with the general work quality check. |
| `pressure_share_steady_update` | 624 | 624 | 624 | 510 | Q4 and Q10 steadiness supports a short team update when things change. |
| `pressure_ask_about_blockers` | 610 | 610 | 610 | 610 | Deadline and stalled-team encouragement supports offering practical help. Grouped with support-fit advice. |
| `pressure_limit_the_checks` | 621 | 621 | 621 | 534 | Q2 and Q10 careful choices support selecting the two highest-impact checks. |
| `pressure_small_pause` | 20 | 1,616 | 26 | 0 | Different situations support a checkpoint before changing priorities. The goal differs from a general progress update. |
| `work_define_done` | 2,679 | 2,679 | 2,679 | 1,974 | Clear requirements support an observable completion condition. |
| `work_timebox_planning` | 10 | 2,679 | 12 | 0 | Structured choices support bounding a low-risk planning session. The action avoids a perfectionism claim. |
| `work_document_one_step` | 13 | 4,998 | 14 | 0 | Structure plus coordination supports a reusable instruction with a colleague’s feedback. |
| `work_quality_buffer` | 4,504 | 4,530 | 4,504 | 2,099 | An accuracy preference supports reserving review time. Shares practice with the deadline version. |
| `work_use_collaboration_deliberately` | 1,181 | 2,643 | 1,181 | 19 | Interaction choices support trying a group/individual split. The copy no longer treats Q7 and Q12 as workplace scenarios. |
| `work_choose_a_stretch_goal` | 4,255 | 4,623 | 4,255 | 744 | Challenge and progress cues support an optional stretch goal with a finish line. |

### Behavioral signals

Counts represent assessments with at least one selected answer supporting the signal.

| Signal | Assessments |
| --- | ---: |
| `quick_decision_preference` | 4,449 |
| `collaborative_decision_preference` | 4,328 |
| `relationship_consideration` | 4,415 |
| `careful_evaluation` | 8,270 |
| `initiative_preference` | 8,603 |
| `encouraging_others` | 8,198 |
| `goal_orientation` | 8,233 |
| `direct_communication` | 5,834 |
| `expressive_communication` | 7,651 |
| `supportive_communication` | 8,096 |
| `specific_communication` | 5,733 |
| `state_position` | 2,506 |
| `dialogue_during_disagreement` | 2,558 |
| `seek_common_ground` | 4,397 |
| `fact_based_disagreement` | 2,447 |
| `decisive_resolution` | 2,452 |
| `supportive_teamwork` | 9,552 |
| `collaborative_ideation` | 8,201 |
| `coordination_clarity` | 7,626 |
| `act_on_setback` | 2,520 |
| `experimentation_preference` | 4,335 |
| `gradual_adaptation` | 5,758 |
| `problem_diagnosis` | 5,813 |
| `consult_when_adapting` | 4,378 |
| `speed_under_pressure` | 4,412 |
| `care_under_pressure` | 4,327 |
| `steady_under_pressure` | 4,494 |
| `rally_under_pressure` | 4,344 |
| `structured_work_preference` | 6,934 |
| `stability_preference` | 7,556 |
| `quality_focus` | 8,205 |
| `social_work_preference` | 6,882 |
| `challenge_preference` | 5,720 |

## Personalization and situational choices

The audit ran **25 deliberate same-score comparison pairs**. Twenty-three swap two answer dimensions across named questions to change evidence for a recommendation. Each pair preserved raw counts, percentages and the complete score-based profile. Both sides were checked against the selected option IDs and exact answer text. Two additional pairs preserved relevant supporting questions and produced the same recommendation content, order and growth plan. Where a supporting answer changed between equivalent options, the citation still points to the actual option selected. [Comparison and contrast tests](../tests/Feature/AssessmentPersonalizationAuditTest.php)

| Combination | Verified behavior |
| --- | --- |
| Quick decisions and careful evaluation | Q2 or Q10 supplies urgency and Q19 supplies comparison for a personal decision. The contextual recommendation cites both. General quick-decision advice is withheld when careful evaluation conflicts with its eligibility. |
| Independent and collaborative work | A preference for freedom at Q20 can coexist with seeking input at Q19. Leadership at Q3 and listening at Q17 are also reported together in their separate team situations. |
| Direct communication and relationship consideration | Direct disagreement can coexist with considering people at Q19 and hearing concerns at Q17. The context-specific conflict advice combines the two approaches and excludes the broad disagreement suggestion where applicable. |
| Stability and experimentation | Immediate action, trying a new idea and gradual adjustment can appear in different contexts. The observations cite the selected questions, and the broad small-trial suggestion has a gradual-adjustment conflict check. |
| Quality and speed | Acting promptly in Q2 and checking important details at Q10 can support a targeted final check. The advice keeps both source questions rather than turning one choice into a general work habit. |

The fixture review treated these combinations as situational differences. Advice conflicts are scoped eligibility checks for particular practices. A missing signal does not enter the evidence as its opposite. The generic contrast presenter shows at most one contextual passage per category, which can leave other supported distinctions implicit.

## Bias and question quality

| Dimension | Review |
| --- | --- |
| D | Initiative, clear requests and timely decisions are presented as preferences. The title “The Driver” and Q17's wording can carry status or assertiveness connotations. The four extreme-profile fixtures contain explanatory strengths and practical suggestions rather than comparative claims about who leads best. |
| I | Idea sharing, interaction and encouragement appear as positive contributions. Suggestions about asking questions and scheduling individual work are practices to try. General motivation and frustration answers now support interaction language without an invented workplace setting. |
| S | Cooperation, stability and maintaining team coordination are positive contributions. Advice about naming needs is optional and tied to cooperation choices. The strong S fixture includes four evidence-backed strengths. |
| C | Accuracy, preparation and specific explanations are preferences. The time-box and quality-check exercises are optional practices grounded in the choices. The fixture makes no perfectionism or competence inference. |

The reviewed outputs treat low scores as fewer selections for that dimension. The strong profiles have six eligible suggestions each. Differences in the number of displayed categories or strengths reflect coverage and presentation limits. The ten fixtures were read for deficit language and evidence overstatement, and the identified over-specific wording was corrected. This was a qualitative review of authored content and synthetic outputs.

The bank review found repeated initiative and teamwork concepts, several compound options, uneven social attractiveness, and an emphasis on work and groups. Q14's encouraging and considerate answers illustrate close wording across two dimensions. Q12 and Q18 combine indirect evidence with choices about frustration and desired recognition. All mappings remain internally consistent with one choice per dimension on each question. Suggested revisions and evidence-mapping changes require approval and a new assessment version. [Question bank review and proposed wording](question-bank-audit.md)

## Session and privacy verification

- Automated requests used independent encrypted session cookie jars. Completing or restarting one session preserved the other session's result. Direct access from a fresh session returned instructions, and in-progress access returned the current question.
- The test clock advanced past the session lifetime and confirmed that the old cookie no longer restored a result. Incompatible assessment and scoring versions, incomplete answers, invalid option order, and malformed attempt values recover safely.
- A missing field in the saved validation selection reproduced a server error before the fix. A foreign option also overrode a valid saved choice. The questionnaire now checks the saved selection against the current attempt, question, and option list before using it.
- The submitted-score and cross-question option tests rejected client manipulation. The questionnaire renders opaque option IDs and public answer text. Result HTML contains the selected evidence text and question references.
- Instructions, questionnaire, completion, and result pages now share the `private, no-store` policy on successful responses. The instructions and completion pages previously used the framework's private revalidation default. The policy uses Laravel's route cache-header middleware. [Laravel 13 response headers](https://laravel.com/docs/13.x/responses#cache-control-middleware)
- Headless Chrome completed an all-D assessment in one isolated browser context and an all-I assessment in another. Actual page-navigation headers showed `private, no-store`. Direct result access, navigating back after restart, clearing the second context's cookies, and reloading the first context all behaved as expected. Backend expiry was tested with the clock rather than waiting for the real lifetime.

## Findings and decisions

Critical findings **0**. High findings **0**.

| Severity | Finding | Disposition |
| --- | --- | --- |
| Medium | A missing saved-selection field could return HTTP 500, and a stale foreign option could displace the saved selection. | Fixed and regression-tested. |
| Medium | Two session-dependent pages allowed private cache storage subject to revalidation. | Applied the existing no-store intent to all four private GET pages and verified it in Chrome. |
| Medium | Offer-boundary advice and gradual-change advice could each produce substantively duplicated actions. | Grouped each pair as a single practice and retained the existing ranking. The limited-evidence case now shows one suggestion instead of two overlapping suggestions. |
| Medium | Some explanations and behavior patterns inferred work context, ownership, or problem diagnosis more narrowly than the supporting selections warranted. | Corrected Q12's context label and bounded the social, challenge, learning, and frequency descriptions to the evidence. Added regression coverage for general-motivation and challenging-goal observations. |
| Medium | Repeated workplace and cooperation themes, paired concepts, and unevenly attractive options can influence preferences and advice frequency. | Documented wording and coverage proposals for review. |
| Low | One pre-existing advice rule is structurally shadowed by a broader rule, and the support-boundary correction creates a deliberately grouped lower-priority entry. Other eligible rules have limited display opportunity. | Recorded exact eligibility and the deliberate rare witness. Retiring, changing priorities, or redefining a practice's purpose requires a product decision. |
| Low | A uniform draw usually fills all six positions and does not represent typical respondents or establish usefulness. | Added a deliberate sparse fixture and reported coverage separately from applicability. |

Audit decisions included drawing options independently, using one complete response vector per exhaustive score distribution, retaining all 48 reviewable candidates, merging only the two reproduced practice overlaps, and judging repeated evidence by distinct questions. The explicit classification thresholds, score formula and question/option assignments were retained. Any future version should consider peer review of neutral wording, a separate review of indirect evidence, a context-aware ranking review, and versioned changes if thresholds or meanings are approved.

## Verification summary

- **106 PHPUnit tests passed with 114,566 assertions.** Pint, Blade compilation, the production Vite build, and the working-tree whitespace check passed.
- **1,771** score distributions, **10,000** full results per deterministic simulation, **25** same-score comparison pairs, and **10** human-readable synthetic fixtures were verified.
- The CLI audit rejects execution in production and has no public web route.
- This audit establishes software consistency and rule coverage. Psychometric validity and the usefulness of advice for real respondents would require a separate study.

[Representative synthetic results](phase-2-1-synthetic-results.md)
