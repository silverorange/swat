<?php

/**
 * Number tools.
 *
 * @copyright 2008-2026 silverorange
 * @license   http://www.gnu.org/copyleft/lesser.html LGPL License 2.1
 */
class SwatNumber extends SwatObject
{
    /**
     * Rounds a number up, toward positive infinity (a ceiling), to the
     * specified number of fractional digits.
     *
     * This is not round-half-up. Any value with more fractional digits than
     * requested is rounded up, so 1.0001 to two digits is 1.01 and -1.5 to
     * zero digits is -1.
     *
     * Floating-point noise from the multiplication is removed before taking
     * the ceiling, so a value that already has no more than the requested
     * number of fractional digits is returned unchanged. For example, 0.07
     * to two digits is 0.07, not 0.08.
     *
     * TODO: once the minimum supported PHP version is 8.4, replace this with
     * PHP's native round() using RoundingMode::PositiveInfinity, which does
     * the same thing, and deprecate this method.
     *
     * @param float $value             the value to round
     * @param int   $fractional_digits the number of fractional digits in the
     *                                 rounded result
     *
     * @return float the rounded value
     */
    public static function roundUp($value, $fractional_digits)
    {
        $power = pow(10, $fractional_digits);

        return ceil(round($value * $power, 9)) / $power;
    }

    /**
     * Rounds a number to the specified number of fractional digits using the
     * round-to-even rounding method.
     *
     * Round-to-even is primarily used for monetary values. See
     * {@link http://en.wikipedia.org/wiki/Rounding#Round_half_to_even}.
     *
     * @deprecated use PHP's native round() function with the
     *             PHP_ROUND_HALF_EVEN mode directly. This method is kept so
     *             code that calls it keeps working, and it will be removed in
     *             a future release.
     *
     * @param float $value             the value to round
     * @param int   $fractional_digits the number of fractional digits in the
     *                                 rounded result
     *
     * @return float the rounded value
     */
    public static function roundToEven($value, $fractional_digits)
    {
        return round($value, $fractional_digits, PHP_ROUND_HALF_EVEN);
    }

    /**
     * Formats an integer as an ordinal number (1st, 2nd, 3rd).
     *
     * If the 'intl' extension is available, the ICU number formatter and
     * string normalizers are used to get a correctly formatted ordinal for
     * the current locale.
     *
     * If the 'intl' extension is not available, this method is only safe for
     * English locales. The fallback implementation is mostly taken from the
     * following comment on php.net:
     * {@link http://www.php.net/manual/en/function.number-format.php#89655}
     *
     * @param int $value the numeric value to format
     *
     * @return string the ordinal-formatted value
     */
    public static function ordinal($value)
    {
        $value = intval($value);

        if (extension_loaded('intl')) {
            // get current locale
            $locale = setlocale(LC_ALL, '0');

            static $formatters = [];

            if (!isset($formatters[$locale])) {
                $formatters[$locale] = new NumberFormatter(
                    $locale,
                    NumberFormatter::ORDINAL,
                );
            }

            // format ordinal
            $ordinal_value = $formatters[$locale]->format($value);

            // decompose to latin-1 characters (removes superscripts)
            $ordinal_value = Normalizer::normalize(
                $ordinal_value,
                Normalizer::FORM_KC,
            );
        } else {
            // fallback implementation if icu is not available
            $ordinal_value = abs($value);

            switch ($ordinal_value % 100) {
                case 11:
                case 12:
                case 13:
                    $ordinal_value = sprintf(Swat::_('%sth'), $ordinal_value);
                    break;

                default:
                    // Handle 1st, 2nd, 3rd
                    switch ($value % 10) {
                        case 1:
                            $ordinal_value = sprintf(
                                Swat::_('%sst'),
                                $ordinal_value,
                            );
                            break;

                        case 2:
                            $ordinal_value = sprintf(
                                Swat::_('%snd'),
                                $ordinal_value,
                            );
                            break;

                        case 3:
                            $ordinal_value = sprintf(
                                Swat::_('%srd'),
                                $ordinal_value,
                            );
                            break;

                        default:
                            $ordinal_value = sprintf(
                                Swat::_('%sth'),
                                $ordinal_value,
                            );
                    }
            }
        }

        return $ordinal_value;
    }

    /**
     * Don't allow instantiation of the SwatNumber object.
     *
     * This class contains only static methods and should not be instantiated.
     */
    private function __construct() {}
}
