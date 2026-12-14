<?php

return [
    'assessment_version' => '1.0',
    'scoring_version' => '1.0',

    'dimensions' => [
        'D' => ['name' => 'Dominance', 'description' => 'Action-oriented, decisive, competitive and results-focused.'],
        'I' => ['name' => 'Influence', 'description' => 'Social, expressive, enthusiastic and persuasive.'],
        'S' => ['name' => 'Steadiness', 'description' => 'Patient, supportive, consistent and cooperative.'],
        'C' => ['name' => 'Conscientiousness', 'description' => 'Analytical, detail-oriented, systematic and quality-focused.'],
    ],

    'questions' => [
        1 => [
            'prompt' => 'When working on a challenging task, I usually:',
            'context' => 'a challenging task',
            'options' => [
                'opt_f14ea6ba' => [
                    'text' => 'Take charge and start solving it immediately.',
                    'dimension' => 'D',
                    'signals' => ['initiative_preference'],
                ],
                'opt_83950a3c' => [
                    'text' => 'Discuss ideas with others and build enthusiasm.',
                    'dimension' => 'I',
                    'signals' => ['collaborative_ideation', 'expressive_communication', 'encouraging_others'],
                ],
                'opt_74ab4e0c' => [
                    'text' => 'Make sure everyone feels comfortable before proceeding.',
                    'dimension' => 'S',
                    'signals' => ['supportive_teamwork'],
                ],
                'opt_9aaf9c3d' => [
                    'text' => 'Examine the details before deciding what to do.',
                    'dimension' => 'C',
                    'signals' => ['careful_evaluation'],
                ],
            ],
        ],
        2 => [
            'prompt' => 'When a decision needs to be made quickly, I tend to:',
            'context' => 'a decision with little time',
            'options' => [
                'opt_b72ec6aa' => [
                    'text' => 'Make a decision and move forward.',
                    'dimension' => 'D',
                    'signals' => ['quick_decision_preference', 'speed_under_pressure'],
                ],
                'opt_b3526c10' => [
                    'text' => 'Discuss possibilities with people around me.',
                    'dimension' => 'I',
                    'signals' => ['collaborative_decision_preference'],
                ],
                'opt_36a198c4' => [
                    'text' => 'Consider how the decision affects everyone.',
                    'dimension' => 'S',
                    'signals' => ['relationship_consideration'],
                ],
                'opt_0fe80dd2' => [
                    'text' => 'Check the available information carefully.',
                    'dimension' => 'C',
                    'signals' => ['careful_evaluation', 'care_under_pressure'],
                ],
            ],
        ],
        3 => [
            'prompt' => 'In a group project, I naturally prefer to:',
            'context' => 'a group project',
            'options' => [
                'opt_3015f646' => [
                    'text' => 'Lead the project and focus on achieving the goal.',
                    'dimension' => 'D',
                    'signals' => ['initiative_preference', 'goal_orientation'],
                ],
                'opt_f756dcdd' => [
                    'text' => 'Motivate people and generate ideas.',
                    'dimension' => 'I',
                    'signals' => ['encouraging_others', 'collaborative_ideation'],
                ],
                'opt_43c523ce' => [
                    'text' => 'Support the team and maintain cooperation.',
                    'dimension' => 'S',
                    'signals' => ['supportive_teamwork'],
                ],
                'opt_9cacc7df' => [
                    'text' => 'Organize the work and monitor quality.',
                    'dimension' => 'C',
                    'signals' => ['coordination_clarity', 'quality_focus'],
                ],
            ],
        ],
        4 => [
            'prompt' => 'When something does not go according to plan, I usually:',
            'context' => 'a setback',
            'options' => [
                'opt_3de4c67f' => [
                    'text' => 'Find a solution and take immediate action.',
                    'dimension' => 'D',
                    'signals' => ['act_on_setback'],
                ],
                'opt_56747520' => [
                    'text' => 'Talk with others and explore alternatives.',
                    'dimension' => 'I',
                    'signals' => ['consult_when_adapting', 'collaborative_ideation'],
                ],
                'opt_7682eca1' => [
                    'text' => 'Stay calm and try to maintain stability.',
                    'dimension' => 'S',
                    'signals' => ['gradual_adaptation', 'steady_under_pressure'],
                ],
                'opt_be698eaf' => [
                    'text' => 'Identify exactly what went wrong.',
                    'dimension' => 'C',
                    'signals' => ['problem_diagnosis'],
                ],
            ],
        ],
        5 => [
            'prompt' => 'Which work environment do you prefer?',
            'context' => 'a preferred work environment',
            'options' => [
                'opt_f9a0ce8a' => [
                    'text' => 'Competitive, challenging and results-driven.',
                    'dimension' => 'D',
                    'signals' => ['challenge_preference'],
                ],
                'opt_a09621cc' => [
                    'text' => 'Social, energetic and collaborative.',
                    'dimension' => 'I',
                    'signals' => ['social_work_preference'],
                ],
                'opt_9e5af16f' => [
                    'text' => 'Stable, friendly and supportive.',
                    'dimension' => 'S',
                    'signals' => ['stability_preference', 'supportive_teamwork'],
                ],
                'opt_bfcc2443' => [
                    'text' => 'Organized, structured and systematic.',
                    'dimension' => 'C',
                    'signals' => ['structured_work_preference'],
                ],
            ],
        ],
        6 => [
            'prompt' => 'When someone disagrees with my opinion, I usually:',
            'context' => 'a disagreement',
            'options' => [
                'opt_8e23cbf3' => [
                    'text' => 'Defend my position directly.',
                    'dimension' => 'D',
                    'signals' => ['state_position', 'direct_communication'],
                ],
                'opt_587ed75d' => [
                    'text' => 'Try to persuade them through discussion.',
                    'dimension' => 'I',
                    'signals' => ['dialogue_during_disagreement'],
                ],
                'opt_8178b9af' => [
                    'text' => 'Listen patiently and look for common ground.',
                    'dimension' => 'S',
                    'signals' => ['seek_common_ground', 'supportive_communication'],
                ],
                'opt_0583007d' => [
                    'text' => 'Explain my position using facts and reasoning.',
                    'dimension' => 'C',
                    'signals' => ['fact_based_disagreement', 'specific_communication'],
                ],
            ],
        ],
        7 => [
            'prompt' => 'What motivates you most?',
            'context' => 'personal motivation',
            'options' => [
                'opt_c24538e1' => [
                    'text' => 'Achieving difficult goals and winning challenges.',
                    'dimension' => 'D',
                    'signals' => ['goal_orientation', 'challenge_preference'],
                ],
                'opt_299e2553' => [
                    'text' => 'Recognition and positive interactions.',
                    'dimension' => 'I',
                    'signals' => ['social_work_preference'],
                ],
                'opt_66df095e' => [
                    'text' => 'Security and good relationships.',
                    'dimension' => 'S',
                    'signals' => ['stability_preference'],
                ],
                'opt_9aab866f' => [
                    'text' => 'Accuracy and producing high-quality work.',
                    'dimension' => 'C',
                    'signals' => ['quality_focus'],
                ],
            ],
        ],
        8 => [
            'prompt' => 'When facing an unfamiliar situation, I usually:',
            'context' => 'an unfamiliar situation',
            'options' => [
                'opt_9be2cd8a' => [
                    'text' => 'Take initiative and figure things out along the way.',
                    'dimension' => 'D',
                    'signals' => ['initiative_preference', 'experimentation_preference'],
                ],
                'opt_79b484b2' => [
                    'text' => 'Talk to people and gather ideas.',
                    'dimension' => 'I',
                    'signals' => ['consult_when_adapting', 'collaborative_ideation'],
                ],
                'opt_d0279e75' => [
                    'text' => 'Observe first and adjust gradually.',
                    'dimension' => 'S',
                    'signals' => ['gradual_adaptation'],
                ],
                'opt_531d5a32' => [
                    'text' => 'Research the situation before taking action.',
                    'dimension' => 'C',
                    'signals' => ['problem_diagnosis', 'careful_evaluation'],
                ],
            ],
        ],
        9 => [
            'prompt' => 'When working with other people, I value:',
            'context' => 'working with other people',
            'options' => [
                'opt_614c901a' => [
                    'text' => 'Efficiency and achieving objectives.',
                    'dimension' => 'D',
                    'signals' => ['goal_orientation'],
                ],
                'opt_d008df06' => [
                    'text' => 'Enthusiasm and open communication.',
                    'dimension' => 'I',
                    'signals' => ['expressive_communication'],
                ],
                'opt_e00d2fe0' => [
                    'text' => 'Trust and cooperation.',
                    'dimension' => 'S',
                    'signals' => ['supportive_teamwork'],
                ],
                'opt_754430d5' => [
                    'text' => 'Clear expectations and accuracy.',
                    'dimension' => 'C',
                    'signals' => ['coordination_clarity', 'quality_focus'],
                ],
            ],
        ],
        10 => [
            'prompt' => 'When deadlines become tight, I tend to:',
            'context' => 'a tight deadline',
            'options' => [
                'opt_1afe6398' => [
                    'text' => 'Focus on completing the task as quickly as possible.',
                    'dimension' => 'D',
                    'signals' => ['speed_under_pressure'],
                ],
                'opt_3e838f64' => [
                    'text' => 'Energize others and keep everyone motivated.',
                    'dimension' => 'I',
                    'signals' => ['rally_under_pressure', 'encouraging_others'],
                ],
                'opt_cf54ba66' => [
                    'text' => 'Remain patient and help maintain team stability.',
                    'dimension' => 'S',
                    'signals' => ['steady_under_pressure', 'supportive_teamwork'],
                ],
                'opt_5f5124cb' => [
                    'text' => 'Prioritize carefully and check important details.',
                    'dimension' => 'C',
                    'signals' => ['care_under_pressure', 'quality_focus'],
                ],
            ],
        ],
        11 => [
            'prompt' => 'How do you generally approach new ideas?',
            'context' => 'a new idea',
            'options' => [
                'opt_07447669' => [
                    'text' => 'Test them quickly and see whether they work.',
                    'dimension' => 'D',
                    'signals' => ['experimentation_preference'],
                ],
                'opt_9d47b791' => [
                    'text' => 'Get excited and share them with others.',
                    'dimension' => 'I',
                    'signals' => ['expressive_communication'],
                ],
                'opt_505ddeef' => [
                    'text' => 'Consider how they affect existing routines.',
                    'dimension' => 'S',
                    'signals' => ['gradual_adaptation', 'stability_preference'],
                ],
                'opt_5b79d371' => [
                    'text' => 'Evaluate their feasibility and potential risks.',
                    'dimension' => 'C',
                    'signals' => ['careful_evaluation'],
                ],
            ],
        ],
        12 => [
            'prompt' => 'What frustrates you most?',
            'context' => 'a frustrating work situation',
            'options' => [
                'opt_576c3521' => [
                    'text' => 'Slow progress and unnecessary delays.',
                    'dimension' => 'D',
                    'signals' => ['goal_orientation'],
                ],
                'opt_9565516e' => [
                    'text' => 'Lack of interaction and enthusiasm.',
                    'dimension' => 'I',
                    'signals' => ['social_work_preference'],
                ],
                'opt_3f7f4f2e' => [
                    'text' => 'Conflict and unpredictable changes.',
                    'dimension' => 'S',
                    'signals' => ['stability_preference'],
                ],
                'opt_9b72888b' => [
                    'text' => 'Carelessness and poorly organized work.',
                    'dimension' => 'C',
                    'signals' => ['quality_focus'],
                ],
            ],
        ],
        13 => [
            'prompt' => 'When someone asks for your help, you usually:',
            'context' => 'someone asking for help',
            'options' => [
                'opt_40b17b92' => [
                    'text' => 'Give them a direct solution.',
                    'dimension' => 'D',
                    'signals' => ['direct_communication'],
                ],
                'opt_e3ea75bb' => [
                    'text' => 'Encourage them and talk through the situation.',
                    'dimension' => 'I',
                    'signals' => ['encouraging_others', 'supportive_communication'],
                ],
                'opt_ed219692' => [
                    'text' => 'Listen patiently and provide support.',
                    'dimension' => 'S',
                    'signals' => ['supportive_communication', 'supportive_teamwork'],
                ],
                'opt_4e58cb43' => [
                    'text' => 'Analyze the problem and suggest a structured solution.',
                    'dimension' => 'C',
                    'signals' => ['specific_communication', 'structured_work_preference'],
                ],
            ],
        ],
        14 => [
            'prompt' => 'How do you prefer to receive feedback?',
            'context' => 'receiving feedback',
            'options' => [
                'opt_e086dc33' => [
                    'text' => 'Directly, with clear actions for improvement.',
                    'dimension' => 'D',
                    'signals' => ['direct_communication'],
                ],
                'opt_838c6f10' => [
                    'text' => 'Through an encouraging and positive conversation.',
                    'dimension' => 'I',
                    'signals' => ['supportive_communication'],
                ],
                'opt_5cf7450b' => [
                    'text' => 'In a considerate and supportive manner.',
                    'dimension' => 'S',
                    'signals' => ['supportive_communication'],
                ],
                'opt_173a5d89' => [
                    'text' => 'With specific examples and detailed explanations.',
                    'dimension' => 'C',
                    'signals' => ['specific_communication'],
                ],
            ],
        ],
        15 => [
            'prompt' => 'When starting a new project, my first priority is:',
            'context' => 'the start of a project',
            'options' => [
                'opt_0dc83703' => [
                    'text' => 'Defining the goal and getting started.',
                    'dimension' => 'D',
                    'signals' => ['initiative_preference', 'goal_orientation'],
                ],
                'opt_dc3f0c73' => [
                    'text' => 'Sharing the idea and involving people.',
                    'dimension' => 'I',
                    'signals' => ['collaborative_ideation', 'expressive_communication'],
                ],
                'opt_ebaceb98' => [
                    'text' => 'Understanding who is involved and what support is needed.',
                    'dimension' => 'S',
                    'signals' => ['supportive_teamwork'],
                ],
                'opt_118ab730' => [
                    'text' => 'Creating a plan and identifying requirements.',
                    'dimension' => 'C',
                    'signals' => ['coordination_clarity', 'structured_work_preference'],
                ],
            ],
        ],
        16 => [
            'prompt' => 'Which statement describes you best?',
            'context' => 'describing your usual approach',
            'options' => [
                'opt_956f078d' => [
                    'text' => 'I like taking responsibility and making things happen.',
                    'dimension' => 'D',
                    'signals' => ['initiative_preference'],
                ],
                'opt_dbf2fe9b' => [
                    'text' => 'I enjoy connecting with people and sharing ideas.',
                    'dimension' => 'I',
                    'signals' => ['expressive_communication'],
                ],
                'opt_08ccb04a' => [
                    'text' => 'I prefer helping others and maintaining harmony.',
                    'dimension' => 'S',
                    'signals' => ['supportive_teamwork'],
                ],
                'opt_109b701c' => [
                    'text' => 'I like solving problems through careful analysis.',
                    'dimension' => 'C',
                    'signals' => ['careful_evaluation'],
                ],
            ],
        ],
        17 => [
            'prompt' => 'If a team is struggling to make progress, I am most likely to:',
            'context' => 'a team that is struggling to make progress',
            'options' => [
                'opt_1b7728dc' => [
                    'text' => 'Take control and push the team toward a decision.',
                    'dimension' => 'D',
                    'signals' => ['initiative_preference', 'decisive_resolution'],
                ],
                'opt_7a854102' => [
                    'text' => 'Motivate everyone and encourage fresh ideas.',
                    'dimension' => 'I',
                    'signals' => ['rally_under_pressure', 'encouraging_others'],
                ],
                'opt_af695eba' => [
                    'text' => 'Understand everyone\'s concerns and restore cooperation.',
                    'dimension' => 'S',
                    'signals' => ['seek_common_ground', 'supportive_teamwork'],
                ],
                'opt_19d456a5' => [
                    'text' => 'Identify the process problems and suggest improvements.',
                    'dimension' => 'C',
                    'signals' => ['coordination_clarity', 'problem_diagnosis'],
                ],
            ],
        ],
        18 => [
            'prompt' => 'What would you most like people to recognize about you?',
            'context' => 'the contribution you would like recognized',
            'options' => [
                'opt_6a308187' => [
                    'text' => 'My ability to achieve results.',
                    'dimension' => 'D',
                    'signals' => ['goal_orientation'],
                ],
                'opt_ad74f819' => [
                    'text' => 'My ability to inspire and connect with people.',
                    'dimension' => 'I',
                    'signals' => ['encouraging_others'],
                ],
                'opt_d6b05ba9' => [
                    'text' => 'My reliability and willingness to help.',
                    'dimension' => 'S',
                    'signals' => ['supportive_teamwork'],
                ],
                'opt_a41b28cc' => [
                    'text' => 'My knowledge and attention to detail.',
                    'dimension' => 'C',
                    'signals' => ['quality_focus'],
                ],
            ],
        ],
        19 => [
            'prompt' => 'When making an important personal decision, I tend to:',
            'context' => 'an important personal decision',
            'options' => [
                'opt_1c26ad7e' => [
                    'text' => 'Decide confidently and move forward.',
                    'dimension' => 'D',
                    'signals' => ['quick_decision_preference'],
                ],
                'opt_10ac0e15' => [
                    'text' => 'Discuss it with people I trust.',
                    'dimension' => 'I',
                    'signals' => ['collaborative_decision_preference'],
                ],
                'opt_5490393c' => [
                    'text' => 'Take my time and consider the impact on others.',
                    'dimension' => 'S',
                    'signals' => ['relationship_consideration'],
                ],
                'opt_f19cb72e' => [
                    'text' => 'Compare information and carefully evaluate alternatives.',
                    'dimension' => 'C',
                    'signals' => ['careful_evaluation'],
                ],
            ],
        ],
        20 => [
            'prompt' => 'Which statement best describes your preferred way of working?',
            'context' => 'your preferred way of working',
            'options' => [
                'opt_3b637105' => [
                    'text' => 'I prefer freedom, responsibility and challenging goals.',
                    'dimension' => 'D',
                    'signals' => ['challenge_preference', 'initiative_preference'],
                ],
                'opt_d672e2e8' => [
                    'text' => 'I prefer interaction, creativity and teamwork.',
                    'dimension' => 'I',
                    'signals' => ['social_work_preference', 'collaborative_ideation'],
                ],
                'opt_a6574894' => [
                    'text' => 'I prefer consistency, cooperation and stability.',
                    'dimension' => 'S',
                    'signals' => ['stability_preference', 'supportive_teamwork'],
                ],
                'opt_6b8450b0' => [
                    'text' => 'I prefer structure, clarity and well-defined processes.',
                    'dimension' => 'C',
                    'signals' => ['structured_work_preference', 'coordination_clarity'],
                ],
            ],
        ],
    ],
];
