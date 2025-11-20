/* This is a generated file, edit the .stub.php file instead.
 * Stub hash: 4dda50fe9565bd50fefdc90dc9a69018f50f0b82 */

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_gen_qrcode, 0, 1, IS_STRING, 1)
	ZEND_ARG_TYPE_INFO(0, text, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, options, IS_ARRAY, 0, "[]")
ZEND_END_ARG_INFO()

ZEND_FUNCTION(gen_qrcode);

static const zend_function_entry ext_functions[] = {
	ZEND_FE(gen_qrcode, arginfo_gen_qrcode)
	ZEND_FE_END
};
