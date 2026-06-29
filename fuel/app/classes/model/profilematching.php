<?php

/**
 * Service class for Profile Matching calculations
 * 
 * Handles all business logic for calculating student major recommendations
 * using the Profile Matching method.
 * 
 * @package  app
 */

class Model_ProfileMatching
{
    /**
     * Core factor weight
     * @var int
     */
    protected $core_factor;

    /**
     * Secondary factor weight
     * @var int
     */
    protected $secondary_factor;

    /**
     * Report weight
     * @var int
     */
    protected $raport_weight;

    /**
     * National exam weight
     * @var int
     */
    protected $un_weight;

    /**
     * General competency weight
     * @var int
     */
    protected $umum_weight;

    /**
     * Group profiles indexed by name
     * @var array
     */
    protected static $group_profiles = [];

    /**
     * Gap to score mapping
     * @var array
     */
    protected static $gap_scores = [
        0 => 5.0,
        1 => 4.5,
        -1 => 4.0,
        2 => 3.5,
        -2 => 3.0,
        3 => 2.5,
        -3 => 2.0,
        4 => 1.5,
        -4 => 1.0,
        5 => 0.5,
    ];

    /**
     * Subject configurations for each major
     * @var array
     */
    protected static $major_configs = [
        'AGAMA' => [
            'raport_core' => ['pai', 'bin', 'big', 'mtk'],
            'raport_secondary' => ['ipa', 'ips'],
            'un_core' => ['bin', 'mtk'],
            'un_secondary' => ['big', 'ipa'],
            'umum_core' => ['tpa', 'bta'],
            'umum_secondary' => ['iq'],
        ],
        'MIA' => [
            'raport_core' => ['bin', 'big', 'mtk', 'ipa'],
            'raport_secondary' => ['pai', 'ips'],
            'un_core' => ['mtk', 'ipa'],
            'un_secondary' => ['bin', 'big'],
            'umum_core' => ['tpa', 'bta'],
            'umum_secondary' => ['iq'],
        ],
        'IIS' => [
            'raport_core' => ['bin', 'big', 'mtk', 'ips'],
            'raport_secondary' => ['pai', 'ipa'],
            'un_core' => ['bin', 'mtk'],
            'un_secondary' => ['big', 'ipa'],
            'umum_core' => ['tpa', 'bta'],
            'umum_secondary' => ['iq'],
        ],
    ];

    /**
     * Constructor - load settings from database
     */
    public function __construct()
    {
        $setting = Model_Setting::find('first');
        if ($setting) {
            $this->core_factor = $setting->core;
            $this->secondary_factor = $setting->secondary;
            $this->raport_weight = $setting->raport;
            $this->un_weight = $setting->un;
            $this->umum_weight = $setting->umum;
        }
    }

    /**
     * Calculate profile matching for a student against a major
     * 
     * @param string $major Major name (AGAMA, MIA, IIS)
     * @param array $scores Student scores
     * @return array Calculation results with raport, un, umum, and total scores
     */
    public function calculate($major, array $scores)
    {
        $gap = $this->calculateGap($major, $scores);
        $weights = $this->convertGapToWeights($gap);
        $criteria = $this->calculateCriteria($major, $weights);
        $total = $this->calculateTotal($criteria);

        return [
            'raport' => $criteria['raport'],
            'un' => $criteria['un'],
            'umum' => $criteria['umum'],
            'total' => $total,
        ];
    }

    /**
     * Calculate gap between student scores and major profile
     * 
     * @param string $major Major name
     * @param array $scores Student scores
     * @return array Gap values
     */
    protected function calculateGap($major, array $scores)
    {
        $profile = $this->getGroupProfile($major);
        
        $gap = [
            $scores['raport_pai'] - $profile->raport_pai,
            $scores['raport_bin'] - $profile->raport_bin,
            $scores['raport_big'] - $profile->raport_big,
            $scores['raport_mtk'] - $profile->raport_mtk,
            $scores['raport_ipa'] - $profile->raport_ipa,
            $scores['raport_ips'] - $profile->raport_ips,
            $scores['un_bin'] - $profile->un_bin,
            $scores['un_big'] - $profile->un_big,
            $scores['un_mtk'] - $profile->un_mtk,
            $scores['un_ipa'] - $profile->un_ipa,
            $scores['tpa'] - $profile->tpa,
            $scores['bta'] - $profile->bta,
            $scores['iq'] - $profile->iq,
        ];

        return $gap;
    }

    /**
     * Convert gap values to weights using predefined scoring
     * 
     * @param array $gap Gap values
     * @return array Weight values
     */
    protected function convertGapToWeights(array $gap)
    {
        $weights = [];
        foreach ($gap as $value) {
            $weights[] = isset(self::$gap_scores[$value]) ? self::$gap_scores[$value] : 0.0;
        }
        return $weights;
    }

    /**
     * Calculate criteria scores for report, national exam, and general competency
     * 
     * @param string $major Major name
     * @param array $weights Weight values
     * @return array Criteria scores
     */
    protected function calculateCriteria($major, array $weights)
    {
        $config = self::$major_configs[$major] ?? self::$major_configs['IIS'];

        // Calculate report score
        $raport_score = $this->calculateSubjectScore(
            $weights,
            $config['raport_core'],
            $config['raport_secondary']
        );

        // Calculate national exam score
        $un_score = $this->calculateSubjectScore(
            $weights,
            $config['un_core'],
            $config['un_secondary'],
            6 // offset for UN subjects
        );

        // Calculate general competency score
        $umum_score = $this->calculateSubjectScore(
            $weights,
            $config['umum_core'],
            $config['umum_secondary'],
            10 // offset for general subjects
        );

        return [
            'raport' => $raport_score,
            'un' => $un_score,
            'umum' => $umum_score,
        ];
    }

    /**
     * Calculate score for a subject category (report, UN, or general)
     * 
     * @param array $weights All weight values
     * @param array $core_subjects Core subject names
     * @param array $secondary_subjects Secondary subject names
     * @param int $offset Offset for weight indices
     * @return float Calculated score
     */
    protected function calculateSubjectScore(array $weights, array $core_subjects, array $secondary_subjects, $offset = 0)
    {
        $subject_map = [
            'raport_pai' => 0, 'raport_bin' => 1, 'raport_big' => 2, 'raport_mtk' => 3,
            'raport_ipa' => 4, 'raport_ips' => 5,
            'un_bin' => 6, 'un_big' => 7, 'un_mtk' => 8, 'un_ipa' => 9,
            'tpa' => 10, 'bta' => 11, 'iq' => 12,
        ];

        // Map subject names to weight indices
        $core_indices = [];
        foreach ($core_subjects as $subject) {
            $core_indices[] = $subject_map[$subject] ?? $offset + array_search($subject, $core_subjects);
        }

        $secondary_indices = [];
        foreach ($secondary_subjects as $subject) {
            $secondary_indices[] = $subject_map[$subject] ?? $offset + array_search($subject, $secondary_subjects);
        }

        // Calculate core factor score
        $core_sum = 0;
        foreach ($core_indices as $index) {
            if (isset($weights[$index])) {
                $core_sum += $weights[$index];
            }
        }
        $core_avg = count($core_indices) > 0 ? $core_sum / count($core_indices) : 0;

        // Calculate secondary factor score
        $secondary_sum = 0;
        foreach ($secondary_indices as $index) {
            if (isset($weights[$index])) {
                $secondary_sum += $weights[$index];
            }
        }
        $secondary_avg = count($secondary_indices) > 0 ? $secondary_sum / count($secondary_indices) : 0;

        // Apply core and secondary factor weights
        return (($this->core_factor / 100) * $core_avg) + (($this->secondary_factor / 100) * $secondary_avg);
    }

    /**
     * Calculate total score from criteria
     * 
     * @param array $criteria Criteria scores
     * @return float Total score
     */
    protected function calculateTotal(array $criteria)
    {
        return (($this->raport_weight / 100) * $criteria['raport']) +
               (($this->un_weight / 100) * $criteria['un']) +
               (($this->umum_weight / 100) * $criteria['umum']);
    }

    /**
     * Get group profile, caching results
     * 
     * @param string $name Group name
     * @return Model_Group Group profile
     */
    protected function getGroupProfile($name)
    {
        if (!isset(self::$group_profiles[$name])) {
            self::$group_profiles[$name] = Model_Group::query()->where('name', $name)->get_one();
        }
        return self::$group_profiles[$name];
    }

    /**
     * Convert IQ score to scale 1-10
     * 
     * @param int $iq_score IQ score
     * @return int Scaled score
     */
    public static function convertIqScore($iq_score)
    {
        if ($iq_score > 139 && $iq_score <= 170) return 10;
        if ($iq_score > 119 && $iq_score <= 139) return 9;
        if ($iq_score > 109 && $iq_score <= 119) return 8;
        if ($iq_score > 89 && $iq_score <= 109) return 7;
        if ($iq_score > 79 && $iq_score <= 89) return 6;
        return 5;
    }

    /**
     * Determine recommended major based on scores
     * 
     * @param string $major1 First major choice
     * @param string $major2 Second major choice
     * @param array $scores Student scores
     * @return string Recommended major
     */
    public function recommendMajor($major1, $major2, array $scores)
    {
        $result1 = $this->calculate($major1, $scores);
        $result2 = $this->calculate($major2, $scores);

        return $result1['total'] >= $result2['total'] ? $major1 : $major2;
    }
}
