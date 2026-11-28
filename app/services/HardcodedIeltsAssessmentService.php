<?php

namespace Service;

if (!defined('ROOT')) {
  die('direct script access denied!');
}

class HardcodedIeltsAssessmentService {
  public const SKILLS = ['listening', 'reading', 'writing', 'speaking'];
  public const DURATION_MINUTES = 15;

  public static function definition(string $skill): ?array {
    $tests = [
      'listening' => [
        'title' => 'Listening',
        'instructions' => 'Listen to the recording and answer all questions. Each correct answer is worth 10 marks.',
        'audio' => ROOT . '/assets/img/listening-test.mp3',
        'questions' => [
          ['id' => 'q1', 'type' => 'text', 'label' => 'Street number'],
          ['id' => 'q2', 'type' => 'text', 'label' => 'Included utility: Gas, heat, water, ___, phone'],
          ['id' => 'q3', 'type' => 'text', 'label' => 'Utility not included'],
          ['id' => 'q4', 'type' => 'text', 'label' => 'Public transport: Underground, ___'],
          ['id' => 'q5', 'type' => 'text', 'label' => 'Tenant surname'],
          [
            'id' => 'q6_8',
            'type' => 'multi',
            'label' => 'Which THREE things should the caller bring to the meeting?',
            'options' => [
              'A' => 'Driving license',
              'B' => 'Passport',
              'C' => 'Tax bill',
              'D' => 'Employment contract',
              'E' => 'Reference from a friend or colleague',
              'F' => 'Reference from an employer',
            ],
          ],
          [
            'id' => 'q9',
            'type' => 'choice',
            'label' => 'What time do the caller and apartment manager decide to meet?',
            'options' => ['A' => '5:30 PM', 'B' => '6:00 PM', 'C' => '6:30 PM'],
          ],
          [
            'id' => 'q10',
            'type' => 'choice',
            'label' => 'Where do they decide to meet?',
            'options' => [
              'A' => 'Near the manager\'s apartment',
              'B' => 'At the caller\'s future apartment',
              'C' => 'At the office',
            ],
          ],
        ],
      ],
      'reading' => [
        'title' => 'Reading',
        'instructions' => 'Read the passage, then answer Questions 1-10. Choose TRUE, FALSE or NOT GIVEN for Questions 1-5 and the correct letter for Questions 6-10.',
        'passage_title' => 'The Tradition of Sudanese Jabana',
        'passage' => 'In Sudan, coffee is much more than a morning drink; it is a symbol of friendship and warm hospitality. Traditional Sudanese coffee, called jabana, is named after the round clay pot used to brew it. Making jabana is a slow and careful process that families and neighbors often share together in the afternoon.' . "\n\n"
          . 'First, green coffee beans are washed and roasted over a small charcoal fire until they turn dark brown and smell rich. Next, the roasted beans are crushed by hand using a wooden mortar and pestle, often mixed with spices like ginger, cardamom, or cloves. The ground coffee is then boiled with water inside the clay jabana pot, which has a narrow neck and a straw filter to keep the coffee grounds inside when pouring.' . "\n\n"
          . 'When the coffee is ready, it is poured from high above into small handleless cups called fanajeen. Guests are usually served three small rounds of coffee, and refusing the first cup is considered impolite. Alongside the coffee, hosts often serve dates, roasted peanuts, or sweet biscuits while everyone talks and shares news.',
        'questions' => [
          [
            'id' => 'q1',
            'type' => 'choice',
            'label' => 'The word jabana refers to both the coffee and the clay pot used to make it.',
            'options' => ['TRUE' => 'TRUE', 'FALSE' => 'FALSE', 'NOT GIVEN' => 'NOT GIVEN'],
          ],
          [
            'id' => 'q2',
            'type' => 'choice',
            'label' => 'Green coffee beans are roasted in an electric oven before they are crushed.',
            'options' => ['TRUE' => 'TRUE', 'FALSE' => 'FALSE', 'NOT GIVEN' => 'NOT GIVEN'],
          ],
          [
            'id' => 'q3',
            'type' => 'choice',
            'label' => 'Spices such as ginger and cardamom are sometimes added to the coffee beans.',
            'options' => ['TRUE' => 'TRUE', 'FALSE' => 'FALSE', 'NOT GIVEN' => 'NOT GIVEN'],
          ],
          [
            'id' => 'q4',
            'type' => 'choice',
            'label' => 'Jabana coffee is always served with milk and honey.',
            'options' => ['TRUE' => 'TRUE', 'FALSE' => 'FALSE', 'NOT GIVEN' => 'NOT GIVEN'],
          ],
          [
            'id' => 'q5',
            'type' => 'choice',
            'label' => 'In Sudanese culture, it is polite to accept the first cup of coffee offered to you.',
            'options' => ['TRUE' => 'TRUE', 'FALSE' => 'FALSE', 'NOT GIVEN' => 'NOT GIVEN'],
          ],
          [
            'id' => 'q6',
            'type' => 'choice',
            'label' => 'What does jabana represent in Sudan?',
            'options' => [
              'A' => 'Wealth and business success',
              'B' => 'Friendship and hospitality',
              'C' => 'A quick drink for busy workers',
            ],
          ],
          [
            'id' => 'q7',
            'type' => 'choice',
            'label' => 'How are the roasted coffee beans crushed?',
            'options' => [
              'A' => 'In a factory machine',
              'B' => 'With a metal blender',
              'C' => 'By hand using a wooden mortar and pestle',
            ],
          ],
          [
            'id' => 'q8',
            'type' => 'choice',
            'label' => 'What keeps the coffee grounds inside the jabana pot during pouring?',
            'options' => [
              'A' => 'A straw filter',
              'B' => 'A paper bag',
              'C' => 'A metal lid',
            ],
          ],
          [
            'id' => 'q9',
            'type' => 'choice',
            'label' => 'What are fanajeen?',
            'options' => [
              'A' => 'Sweet Sudanese biscuits',
              'B' => 'Small cups without handles',
              'C' => 'Charcoal stoves',
            ],
          ],
          [
            'id' => 'q10',
            'type' => 'choice',
            'label' => 'How many small rounds of coffee are guests usually served?',
            'options' => ['A' => 'One', 'B' => 'Two', 'C' => 'Three'],
          ],
        ],
      ],
      'writing' => [
        'title' => 'Writing',
        'instructions' => 'Choose ONE task and write a short timed response. This is a brief placement exercise, not a full IELTS Writing paper.',
        'tasks' => [
          'working_home' => [
            'title' => 'Opinion Essay (Working from Home)',
            'prompt' => 'Many people believe that working from home is more productive than working in a traditional office. To what extent do you agree or disagree with this statement?',
          ],
          'university' => [
            'title' => 'Discussion Essay (University Education)',
            'prompt' => 'Some people think that universities should focus on providing academic knowledge, while others believe they should prepare students for specific careers. Discuss both these views and give your own opinion.',
          ],
          'traffic' => [
            'title' => 'Problem and Solution Essay (Traffic Congestion)',
            'prompt' => 'In many major cities, traffic congestion has become a severe daily problem. What are the main causes of this issue, and what measures can governments take to solve it?',
          ],
          'gap_year' => [
            'title' => 'Advantages and Disadvantages Essay (Gap Year)',
            'prompt' => 'Nowadays, many young people choose to take a "gap year" to travel or work before starting university. Do the advantages of this trend outweigh the disadvantages?',
          ],
          'screen_time' => [
            'title' => 'Two-Part Essay (Screen Time)',
            'prompt' => 'People today spend much more time watching television or using smartphones than they did in the past. Why is this happening? Do you think this is a positive or negative development?',
          ],
        ],
      ],
      'speaking' => [
        'title' => 'Speaking',
        'instructions' => 'Answer each question aloud as if speaking to an examiner. You may add brief notes for your teacher; typed notes do not measure spoken fluency or pronunciation.',
        'parts' => [
          'Part 1 - Personal Information' => [
            'What is your name?',
            'Where are you from?',
            'How old are you?',
            'Do you work or study?',
            'What do you like doing in your free time?',
          ],
          'Part 2 - Everyday Life' => [
            'What time do you usually wake up?',
            'What do you usually have for breakfast?',
            'How do you go to work or school?',
            'What do you usually do in the evening?',
            'What do you like doing at weekends?',
          ],
          'Part 3 - Giving Simple Opinions' => [
            'Do you like learning English? Why?',
            'Is it important to have good friends? Why?',
            'Do you prefer studying alone or with other people?',
            'What is your favourite place in your hometown?',
            'Do you think using a computer is important nowadays?',
          ],
          'Part 4 - One-Minute Speaking Challenge' => [
            'Describe your daily routine. Include what time you wake up, what you do in the morning, what you do during the day, and what you do in the evening.',
          ],
        ],
      ],
    ];

    return $tests[$skill] ?? null;
  }

  public static function answerKey(string $skill): ?array {
    $answerKeys = [
      'listening' => [
        'q1' => ['32'],
        'q2' => ['electricity'],
        'q3' => ['internet'],
        'q4' => ['bus'],
        'q5' => ['hooper'],
        'q6_8' => ['b', 'd', 'e'],
        'q9' => ['c'],
        'q10' => ['b'],
      ],
      'reading' => [
        'q1' => ['true'],
        'q2' => ['false'],
        'q3' => ['true'],
        'q4' => ['not given'],
        'q5' => ['true'],
        'q6' => ['b'],
        'q7' => ['c'],
        'q8' => ['a'],
        'q9' => ['b'],
        'q10' => ['c'],
      ],
    ];

    return $answerKeys[$skill] ?? null;
  }

  public static function score(string $skill, array $answers): ?array {
    $answerKey = self::answerKey($skill);
    if ($answerKey === null) {
      return null;
    }

    $score = 0;
    foreach ($answerKey as $questionId => $accepted) {
      if ($questionId === 'q6_8') {
        continue;
      }
      if (in_array(self::normalizeAnswer($answers[$questionId] ?? ''), $accepted, true)) {
        $score++;
      }
    }
    if ($skill === 'listening') {
      $selected = $answers['q6_8'] ?? [];
      $selected = is_array($selected)
        ? array_values(array_unique(array_map([self::class, 'normalizeAnswer'], $selected)))
        : [];
      $correct = $answerKey['q6_8'];
      $score += count(array_intersect($correct, $selected));
      if (count($selected) > 3) {
        $score -= count($selected) - 3;
      }
      $score = max(0, $score);
    }

    return ['score' => $score, 'total' => 10, 'percentage' => $score * 10];
  }

  public static function checkFeedback(string $skill, array $answers): ?array {
    $answerKey = self::answerKey($skill);
    if ($answerKey === null) {
      return null;
    }

    $feedback = [];
    foreach ($answerKey as $questionId => $accepted) {
      if ($questionId === 'q6_8') {
        $selected = $answers['q6_8'] ?? [];
        $selected = is_array($selected)
          ? array_values(array_unique(array_map([self::class, 'normalizeAnswer'], $selected)))
          : [];
        $points = count(array_intersect($accepted, $selected));
        if (count($selected) > 3) {
          $points -= count($selected) - 3;
        }
        $feedback[$questionId] = max(0, $points);
        continue;
      }

      $feedback[$questionId] = in_array(
        self::normalizeAnswer($answers[$questionId] ?? ''),
        $accepted,
        true
      );
    }

    return $feedback;
  }

  public static function submissionAnswers(string $skill, array $answers): array {
    $records = [];
    if ($skill === 'listening') {
      $labels = [
        'q1' => 'Street number',
        'q2' => 'Included utility',
        'q3' => 'Utility not included',
        'q4' => 'Public transport',
        'q5' => 'Tenant surname',
        'q6_8' => 'Three documents to bring',
        'q9' => 'Meeting time',
        'q10' => 'Meeting place',
      ];
    } elseif ($skill === 'reading') {
      $test = self::definition('reading');
      $labels = [];
      foreach ($test['questions'] as $question) {
        $labels[$question['id']] = $question['label'];
      }
    } elseif ($skill === 'writing') {
      $tasks = self::definition('writing')['tasks'];
      $taskId = isset($answers['task']) && is_string($answers['task'])
        ? $answers['task']
        : '';
      $task = $tasks[$taskId] ?? reset($tasks);
      $records[] = [
        'section' => 'Writing',
        'question' => (string)$task['prompt'],
        'answer' => self::plainAnswer($answers['response'] ?? ''),
      ];
      return $records;
    } elseif ($skill === 'speaking') {
      $parts = self::definition('speaking')['parts'];
      foreach ($parts as $part => $prompts) {
        foreach ($prompts as $index => $prompt) {
          $key = 'q' . (count($records) + 1);
          $records[] = [
            'section' => $part,
            'question' => $prompt,
            'answer' => self::plainAnswer($answers[$key] ?? ''),
          ];
        }
      }
      return $records;
    } else {
      return [];
    }

    foreach ($labels as $questionId => $label) {
      $value = $answers[$questionId] ?? '';
      $records[] = [
        'section' => ucfirst($skill),
        'question' => $label,
        'answer' => is_array($value)
          ? implode(', ', array_map([self::class, 'plainAnswer'], $value))
          : self::plainAnswer($value),
      ];
    }
    return $records;
  }

  public static function emptyAnswers(string $skill): array {
    if ($skill === 'listening') {
      return [
        'q1' => '', 'q2' => '', 'q3' => '', 'q4' => '', 'q5' => '',
        'q6_8' => [], 'q9' => '', 'q10' => '',
      ];
    }
    if ($skill === 'reading') {
      $answers = [];
      foreach (self::definition('reading')['questions'] as $question) {
        $answers[$question['id']] = '';
      }
      return $answers;
    }
    if ($skill === 'writing') {
      return ['task' => 'working_home', 'response' => ''];
    }
    if ($skill === 'speaking') {
      $answers = [];
      for ($index = 1; $index <= 16; $index++) {
        $answers['q' . $index] = '';
      }
      return $answers;
    }
    return [];
  }

  private static function normalizeAnswer($answer): string {
    if (!is_scalar($answer)) {
      return '';
    }
    $answer = strtolower(trim((string)$answer));
    $answer = preg_replace('/[\s\p{P}]+/u', ' ', $answer);
    return trim(is_string($answer) ? $answer : '');
  }

  private static function plainAnswer($answer): string {
    if (!is_scalar($answer)) {
      return '';
    }
    $answer = trim((string)$answer);
    return function_exists('mb_substr')
      ? mb_substr($answer, 0, 10000, 'UTF-8')
      : substr($answer, 0, 10000);
  }
}
