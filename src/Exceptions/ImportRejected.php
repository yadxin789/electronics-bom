<?php

namespace ElectronicsBom\Exceptions;

use RuntimeException;

/**
 * 导入文件被拒（扩展名、体积、行数、压缩包结构不合规）。
 *
 * 与「逐行报错」区分：这里是整份文件不接受，message 直接面向用户展示。
 */
class ImportRejected extends RuntimeException
{
}
