<?php

return [
    'dimensions' => [
        'D' => ['name' => 'Dominance', 'description' => 'Action-oriented, decisive, competitive and results-focused.'],
        'I' => ['name' => 'Influence', 'description' => 'Social, expressive, enthusiastic and persuasive.'],
        'S' => ['name' => 'Steadiness', 'description' => 'Patient, supportive, consistent and cooperative.'],
        'C' => ['name' => 'Conscientiousness', 'description' => 'Analytical, detail-oriented, systematic and quality-focused.'],
    ],

    'questions' => [
        1 => [
            'prompt' => 'When working on a challenging task, I usually:',
            'options' => [
                'A' => ['text' => 'Take charge and start solving it immediately.', 'dimension' => 'D'],
                'B' => ['text' => 'Discuss ideas with others and build enthusiasm.', 'dimension' => 'I'],
                'C' => ['text' => 'Make sure everyone feels comfortable before proceeding.', 'dimension' => 'S'],
                'D' => ['text' => 'Examine the details before deciding what to do.', 'dimension' => 'C'],
            ],
        ],
        2 => [
            'prompt' => 'When a decision needs to be made quickly, I tend to:',
            'options' => [
                'A' => ['text' => 'Make a decision and move forward.', 'dimension' => 'D'],
                'B' => ['text' => 'Discuss possibilities with people around me.', 'dimension' => 'I'],
                'C' => ['text' => 'Consider how the decision affects everyone.', 'dimension' => 'S'],
                'D' => ['text' => 'Check the available information carefully.', 'dimension' => 'C'],
            ],
        ],
        3 => [
            'prompt' => 'In a group project, I naturally prefer to:',
            'options' => [
                'A' => ['text' => 'Lead the project and focus on achieving the goal.', 'dimension' => 'D'],
                'B' => ['text' => 'Motivate people and generate ideas.', 'dimension' => 'I'],
                'C' => ['text' => 'Support the team and maintain cooperation.', 'dimension' => 'S'],
                'D' => ['text' => 'Organize the work and monitor quality.', 'dimension' => 'C'],
            ],
        ],
        4 => [
            'prompt' => 'When something does not go according to plan, I usually:',
            'options' => [
                'A' => ['text' => 'Find a solution and take immediate action.', 'dimension' => 'D'],
                'B' => ['text' => 'Talk with others and explore alternatives.', 'dimension' => 'I'],
                'C' => ['text' => 'Stay calm and try to maintain stability.', 'dimension' => 'S'],
                'D' => ['text' => 'Identify exactly what went wrong.', 'dimension' => 'C'],
            ],
        ],
        5 => [
            'prompt' => 'Which work environment do you prefer?',
            'options' => [
                'A' => ['text' => 'Competitive, challenging and results-driven.', 'dimension' => 'D'],
                'B' => ['text' => 'Social, energetic and collaborative.', 'dimension' => 'I'],
                'C' => ['text' => 'Stable, friendly and supportive.', 'dimension' => 'S'],
                'D' => ['text' => 'Organized, structured and systematic.', 'dimension' => 'C'],
            ],
        ],
        6 => [
            'prompt' => 'When someone disagrees with my opinion, I usually:',
            'options' => [
                'A' => ['text' => 'Defend my position directly.', 'dimension' => 'D'],
                'B' => ['text' => 'Try to persuade them through discussion.', 'dimension' => 'I'],
                'C' => ['text' => 'Listen patiently and look for common ground.', 'dimension' => 'S'],
                'D' => ['text' => 'Explain my position using facts and reasoning.', 'dimension' => 'C'],
            ],
        ],
        7 => [
            'prompt' => 'What motivates you most?',
            'options' => [
                'A' => ['text' => 'Achieving difficult goals and winning challenges.', 'dimension' => 'D'],
                'B' => ['text' => 'Recognition and positive interactions.', 'dimension' => 'I'],
                'C' => ['text' => 'Security and good relationships.', 'dimension' => 'S'],
                'D' => ['text' => 'Accuracy and producing high-quality work.', 'dimension' => 'C'],
            ],
        ],
        8 => [
            'prompt' => 'When facing an unfamiliar situation, I usually:',
            'options' => [
                'A' => ['text' => 'Take initiative and figure things out along the way.', 'dimension' => 'D'],
                'B' => ['text' => 'Talk to people and gather ideas.', 'dimension' => 'I'],
                'C' => ['text' => 'Observe first and adjust gradually.', 'dimension' => 'S'],
                'D' => ['text' => 'Research the situation before taking action.', 'dimension' => 'C'],
            ],
        ],
        9 => [
            'prompt' => 'When working with other people, I value:',
            'options' => [
                'A' => ['text' => 'Efficiency and achieving objectives.', 'dimension' => 'D'],
                'B' => ['text' => 'Enthusiasm and open communication.', 'dimension' => 'I'],
                'C' => ['text' => 'Trust and cooperation.', 'dimension' => 'S'],
                'D' => ['text' => 'Clear expectations and accuracy.', 'dimension' => 'C'],
            ],
        ],
        10 => [
            'prompt' => 'When deadlines become tight, I tend to:',
            'options' => [
                'A' => ['text' => 'Focus on completing the task as quickly as possible.', 'dimension' => 'D'],
                'B' => ['text' => 'Energize others and keep everyone motivated.', 'dimension' => 'I'],
                'C' => ['text' => 'Remain patient and help maintain team stability.', 'dimension' => 'S'],
                'D' => ['text' => 'Prioritize carefully and check important details.', 'dimension' => 'C'],
            ],
        ],
        11 => [
            'prompt' => 'How do you generally approach new ideas?',
            'options' => [
                'A' => ['text' => 'Test them quickly and see whether they work.', 'dimension' => 'D'],
                'B' => ['text' => 'Get excited and share them with others.', 'dimension' => 'I'],
                'C' => ['text' => 'Consider how they affect existing routines.', 'dimension' => 'S'],
                'D' => ['text' => 'Evaluate their feasibility and potential risks.', 'dimension' => 'C'],
            ],
        ],
        12 => [
            'prompt' => 'What frustrates you most?',
            'options' => [
                'A' => ['text' => 'Slow progress and unnecessary delays.', 'dimension' => 'D'],
                'B' => ['text' => 'Lack of interaction and enthusiasm.', 'dimension' => 'I'],
                'C' => ['text' => 'Conflict and unpredictable changes.', 'dimension' => 'S'],
                'D' => ['text' => 'Carelessness and poorly organized work.', 'dimension' => 'C'],
            ],
        ],
        13 => [
            'prompt' => 'When someone asks for your help, you usually:',
            'options' => [
                'A' => ['text' => 'Give them a direct solution.', 'dimension' => 'D'],
                'B' => ['text' => 'Encourage them and talk through the situation.', 'dimension' => 'I'],
                'C' => ['text' => 'Listen patiently and provide support.', 'dimension' => 'S'],
                'D' => ['text' => 'Analyze the problem and suggest a structured solution.', 'dimension' => 'C'],
            ],
        ],
        14 => [
            'prompt' => 'How do you prefer to receive feedback?',
            'options' => [
                'A' => ['text' => 'Directly, with clear actions for improvement.', 'dimension' => 'D'],
                'B' => ['text' => 'Through an encouraging and positive conversation.', 'dimension' => 'I'],
                'C' => ['text' => 'In a considerate and supportive manner.', 'dimension' => 'S'],
                'D' => ['text' => 'With specific examples and detailed explanations.', 'dimension' => 'C'],
            ],
        ],
        15 => [
            'prompt' => 'When starting a new project, my first priority is:',
            'options' => [
                'A' => ['text' => 'Defining the goal and getting started.', 'dimension' => 'D'],
                'B' => ['text' => 'Sharing the idea and involving people.', 'dimension' => 'I'],
                'C' => ['text' => 'Understanding who is involved and what support is needed.', 'dimension' => 'S'],
                'D' => ['text' => 'Creating a plan and identifying requirements.', 'dimension' => 'C'],
            ],
        ],
        16 => [
            'prompt' => 'Which statement describes you best?',
            'options' => [
                'A' => ['text' => 'I like taking responsibility and making things happen.', 'dimension' => 'D'],
                'B' => ['text' => 'I enjoy connecting with people and sharing ideas.', 'dimension' => 'I'],
                'C' => ['text' => 'I prefer helping others and maintaining harmony.', 'dimension' => 'S'],
                'D' => ['text' => 'I like solving problems through careful analysis.', 'dimension' => 'C'],
            ],
        ],
        17 => [
            'prompt' => 'If a team is struggling to make progress, I am most likely to:',
            'options' => [
                'A' => ['text' => 'Take control and push the team toward a decision.', 'dimension' => 'D'],
                'B' => ['text' => 'Motivate everyone and encourage fresh ideas.', 'dimension' => 'I'],
                'C' => ['text' => "Understand everyone's concerns and restore cooperation.", 'dimension' => 'S'],
                'D' => ['text' => 'Identify the process problems and suggest improvements.', 'dimension' => 'C'],
            ],
        ],
        18 => [
            'prompt' => 'What would you most like people to recognize about you?',
            'options' => [
                'A' => ['text' => 'My ability to achieve results.', 'dimension' => 'D'],
                'B' => ['text' => 'My ability to inspire and connect with people.', 'dimension' => 'I'],
                'C' => ['text' => 'My reliability and willingness to help.', 'dimension' => 'S'],
                'D' => ['text' => 'My knowledge and attention to detail.', 'dimension' => 'C'],
            ],
        ],
        19 => [
            'prompt' => 'When making an important personal decision, I tend to:',
            'options' => [
                'A' => ['text' => 'Decide confidently and move forward.', 'dimension' => 'D'],
                'B' => ['text' => 'Discuss it with people I trust.', 'dimension' => 'I'],
                'C' => ['text' => 'Take my time and consider the impact on others.', 'dimension' => 'S'],
                'D' => ['text' => 'Compare information and carefully evaluate alternatives.', 'dimension' => 'C'],
            ],
        ],
        20 => [
            'prompt' => 'Which statement best describes your preferred way of working?',
            'options' => [
                'A' => ['text' => 'I prefer freedom, responsibility and challenging goals.', 'dimension' => 'D'],
                'B' => ['text' => 'I prefer interaction, creativity and teamwork.', 'dimension' => 'I'],
                'C' => ['text' => 'I prefer consistency, cooperation and stability.', 'dimension' => 'S'],
                'D' => ['text' => 'I prefer structure, clarity and well-defined processes.', 'dimension' => 'C'],
            ],
        ],
    ],
];
