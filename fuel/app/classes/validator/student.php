<?php

/**
 * StudentValidator class
 * 
 * Handles validation of student data input
 * 
 * @package  app
 */

class StudentValidator
{
    /**
     * Validation errors
     * @var array
     */
    protected $errors = array();

    /**
     * Validated data
     * @var array
     */
    protected $validatedData = array();

    /**
     * Validation rules
     * @var array
     */
    protected static $rules = array(
        'name' => array('required' => true, 'label' => 'Nama Lengkap'),
        'raport_pai' => array('required' => true, 'label' => 'Raport PAI', 'numeric_between' => array(0, 10)),
        'raport_bin' => array('required' => true, 'label' => 'Raport BIN', 'numeric_between' => array(0, 10)),
        'raport_big' => array('required' => true, 'label' => 'Raport BIG', 'numeric_between' => array(0, 10)),
        'raport_mtk' => array('required' => true, 'label' => 'Raport MTK', 'numeric_between' => array(0, 10)),
        'raport_ipa' => array('required' => true, 'label' => 'Raport IPA', 'numeric_between' => array(0, 10)),
        'raport_ips' => array('required' => true, 'label' => 'Raport IPS', 'numeric_between' => array(0, 10)),
        'un_bin' => array('required' => true, 'label' => 'UN BIN', 'numeric_between' => array(0, 10)),
        'un_big' => array('required' => true, 'label' => 'UN BIG', 'numeric_between' => array(0, 10)),
        'un_mtk' => array('required' => true, 'label' => 'UN MTK', 'numeric_between' => array(0, 10)),
        'un_ipa' => array('required' => true, 'label' => 'UN IPA', 'numeric_between' => array(0, 10)),
        'tpa' => array('required' => true, 'label' => 'Potensi Akademik', 'numeric_between' => array(0, 100)),
        'bta' => array('required' => true, 'label' => 'BTA', 'numeric_between' => array(0, 100)),
        'iq' => array('required' => true, 'label' => 'IQ', 'numeric_between' => array(0, 300)),
    );

    /**
     * Validate input data
     * 
     * @param array $input Input data
     * @return bool True if validation passes
     */
    public function validate(array $input)
    {
        $this->errors = array();
        $this->validatedData = array();

        foreach (self::$rules as $field => $rule)
        {
            $value = isset($input[$field]) ? $input[$field] : null;

            if ($rule['required'] && (empty($value) && $value !== '0'))
            {
                $this->errors[$field] = $rule['label'].' wajib diisi';
                continue;
            }

            if (empty($value) && !$rule['required'])
            {
                continue;
            }

            if (isset($rule['numeric_between']))
            {
                $min = $rule['numeric_between'][0];
                $max = $rule['numeric_between'][1];

                if (!is_numeric($value) || $value < $min || $value > $max)
                {
                    $this->errors[$field] = $rule['label'].' harus berupa angka antara '.$min.' - '.$max;
                    continue;
                }
            }

            $this->validatedData[$field] = $value;
        }

        return empty($this->errors);
    }

    /**
     * Get validation errors
     * 
     * @return array Validation errors
     */
    public function getErrors()
    {
        return $this->errors;
    }

    /**
     * Get validated data
     * 
     * @return array Validated data
     */
    public function getValidatedData()
    {
        return $this->validatedData;
    }
}
