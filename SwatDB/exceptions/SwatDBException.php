<?php

/**
 * A SwatDB Exception.
 *
 * @copyright 2005-2016 silverorange
 * @license   http://www.gnu.org/copyleft/lesser.html LGPL License 2.1
 */
class SwatDBException extends SwatException
{
    /**
     * Creates a new database exception.
     *
     * @param PEAR_Error|string|Throwable|null $message the message of the
     *                                                  exception, or an error
     *                                                  or throwable to wrap
     * @param int                              $code    the code of the exception
     */
    public function __construct($message = null, $code = 0)
    {
        if (is_object($message) && $message instanceof PEAR_Error) {
            $error = $message;
            $message = $error->getMessage();
            $message .= "\n" . $error->getUserInfo();
            $code = $error->getCode();
        }

        parent::__construct($message, $code);
    }
}
