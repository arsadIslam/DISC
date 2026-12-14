<?php

return [
    'minimum_pattern_questions' => 2,

    'categories' => [
        'decision_making' => 'Decision-making',
        'leadership' => 'Leadership and initiative',
        'communication' => 'Communication',
        'conflict' => 'Conflict handling',
        'teamwork' => 'Teamwork',
        'adaptability' => 'Adaptability',
        'pressure' => 'Behaviour under pressure',
        'work' => 'Work preferences',
    ],

    'signals' => [
        'quick_decision_preference' => ['category' => 'decision_making', 'pattern' => 'making a decision and moving forward promptly'],
        'collaborative_decision_preference' => ['category' => 'decision_making', 'pattern' => 'talking through possibilities with other people'],
        'relationship_consideration' => ['category' => 'decision_making', 'pattern' => 'considering how a decision affects other people'],
        'careful_evaluation' => ['category' => 'decision_making', 'pattern' => 'checking information and evaluating options before committing', 'strength' => 'Careful evaluation can surface trade-offs before a choice is made.'],

        'initiative_preference' => ['category' => 'leadership', 'pattern' => 'taking the first step or owning part of the work', 'strength' => 'Initiative can help a group turn a broad goal into a first step.'],
        'encouraging_others' => ['category' => 'leadership', 'pattern' => 'encouraging people to contribute or stay engaged', 'strength' => 'Encouragement can help people contribute when a group needs momentum.'],
        'goal_orientation' => ['category' => 'leadership', 'pattern' => 'prioritizing goals and visible progress'],

        'direct_communication' => ['category' => 'communication', 'pattern' => 'using or preferring clear, direct communication', 'strength' => 'Clear language can make feedback and next steps easier to act on.'],
        'expressive_communication' => ['category' => 'communication', 'pattern' => 'sharing ideas openly and bringing energy to conversations'],
        'supportive_communication' => ['category' => 'communication', 'pattern' => 'valuing encouragement, consideration or patient listening', 'strength' => 'A considerate conversation can make it easier for others to share concerns.'],
        'specific_communication' => ['category' => 'communication', 'pattern' => 'using or preferring specific examples, facts or explanations'],

        'state_position' => ['category' => 'conflict', 'pattern' => 'stating your position directly during a disagreement'],
        'dialogue_during_disagreement' => ['category' => 'conflict', 'pattern' => 'discussing a disagreement to make your case'],
        'seek_common_ground' => ['category' => 'conflict', 'pattern' => 'listening to concerns and looking for common ground', 'strength' => 'Looking for common ground can help people find a next step they can support.'],
        'fact_based_disagreement' => ['category' => 'conflict', 'pattern' => 'using facts and reasoning to explain your point of view'],
        'decisive_resolution' => ['category' => 'conflict', 'pattern' => 'guiding a stalled team toward a decision'],

        'supportive_teamwork' => ['category' => 'teamwork', 'pattern' => 'supporting colleagues and making cooperation easier', 'strength' => 'Support for teammates can make it easier for people to ask for help and share work.'],
        'collaborative_ideation' => ['category' => 'teamwork', 'pattern' => 'exchanging ideas and involving other people', 'strength' => 'Inviting ideas can help a team consider more approaches.'],
        'coordination_clarity' => ['category' => 'teamwork', 'pattern' => 'clarifying expectations, organizing work or improving processes'],

        'act_on_setback' => ['category' => 'adaptability', 'pattern' => 'starting to address a setback immediately'],
        'experimentation_preference' => ['category' => 'adaptability', 'pattern' => 'trying things out and learning from what happens', 'strength' => 'Small experiments can help you learn what works before making a larger change.'],
        'gradual_adaptation' => ['category' => 'adaptability', 'pattern' => 'observing how a change fits existing routines and adjusting gradually'],
        'problem_diagnosis' => ['category' => 'adaptability', 'pattern' => 'investigating a situation or process before choosing a fix', 'strength' => 'Checking what changed can help a team address the source of a problem.'],
        'consult_when_adapting' => ['category' => 'adaptability', 'pattern' => 'asking around or exploring alternatives with others when circumstances change'],

        'speed_under_pressure' => ['category' => 'pressure', 'pattern' => 'moving quickly when time is limited'],
        'care_under_pressure' => ['category' => 'pressure', 'pattern' => 'checking important information when time is tight'],
        'steady_under_pressure' => ['category' => 'pressure', 'pattern' => 'staying steady and helping the group remain coordinated when difficulties arise', 'strength' => 'A steady approach can help a team stay coordinated through changes or tight deadlines.'],
        'rally_under_pressure' => ['category' => 'pressure', 'pattern' => 'encouraging a team when time or progress is limited'],

        'structured_work_preference' => ['category' => 'work', 'pattern' => 'working with organized processes and clear requirements', 'strength' => 'A clear process can help people coordinate work and see what comes next.'],
        'stability_preference' => ['category' => 'work', 'pattern' => 'valuing predictable routines and stable conditions'],
        'quality_focus' => ['category' => 'work', 'pattern' => 'valuing accuracy and paying attention to work quality', 'strength' => 'Attention to details can help make a deliverable easier to use or hand off.'],
        'social_work_preference' => ['category' => 'work', 'pattern' => 'working in an environment with frequent interaction and shared energy'],
        'challenge_preference' => ['category' => 'work', 'pattern' => 'choosing challenging goals and opportunities to take ownership'],
    ],

    'contrasts' => [
        ['quick_decision_preference', 'careful_evaluation'],
        ['speed_under_pressure', 'care_under_pressure'],
        ['experimentation_preference', 'gradual_adaptation'],
        ['act_on_setback', 'gradual_adaptation'],
        ['state_position', 'seek_common_ground'],
    ],

    'contexts' => [
        [
            'category' => 'decision_making',
            'supports' => [2 => 'quick_decision_preference', 19 => 'careful_evaluation'],
            'text' => 'You chose to move forward when a decision had to be made quickly and to compare alternatives for an important personal decision.',
        ],
        [
            'category' => 'decision_making',
            'supports' => [10 => 'speed_under_pressure', 19 => 'careful_evaluation'],
            'text' => 'You selected quick completion under a tight deadline and careful comparison for an important personal decision. The two choices describe different situations.',
        ],
        [
            'category' => 'teamwork',
            'supports' => [3 => 'initiative_preference', 17 => 'seek_common_ground'],
            'text' => 'You chose to lead a group project and to hear others’ concerns when a team was having trouble making progress.',
        ],
    ],
];
