=== WP Admin Boost ===
Contributors: louisowen
Donate link: https://www.idleleo.com/
Tags: performance, cdn, speed, freecdn
Requires at least: 5.5
Tested up to: 5.6
Requires PHP: 7.4
Stable tag: 1.0.5
License: GPLv3 or later
License URI: http://www.gnu.org/licenses/gpl-3.0.html

使用jsdelivr加速WordPress的后台核心小文件与插件小文件，大幅提高后台访问速度。
 
== Description ==
 
# Wp Admin Boost

## 插件功能

使用jsdelivr加速WordPress的后台核心小文件与插件小文件，大幅提高后台访问速度。支持自定义加速插件。

## 注意事项

**请勿使用测试版**插件，请仔细检查加速后是否兼容。可以通过浏览器的Console报错检查兼容性。

此插件与jsdelivr无关，jsdelivr造成的意外损失与本插件无关。

项目地址：[GitHub](https://github.com/paniy/WP-Admin-Boost)

感谢：[WP中国本土化社区](https://wp-china.org/)

**欢迎关注插件主页：**[无主界](https://www.idleleo.com/)
 
== Installation ==
 
1. 安装插件
2. 进入WP Admin Boost设置界面完成设置即可
 
== Frequently Asked Questions ==
 
= 如何使用此插件 =
 
进入设置界面，按照提示使用即可。
 
= 何为不兼容加速的插件 =
 
由于此插件会直接加速后缀为css、js、woff、woff2、jpg、png、gif、svg、webp的全部文件，可能会出现无法加载的情况。请多注意浏览器Console报错信息，即时禁用不支持的插件。
 
== Screenshots ==
 

== Changelog ==
 
= 1.0.5 =
* 修复后台 CDN 预连接输出。
* 迁移多站点旧配置并减少重复扫描。
* 仅替换 Google 资源 URL 的主机名。

= 1.0.4 =
* 加固设置保存校验，修复空排除列表与多站点配置处理。
* 通过 WordPress 资源钩子改写 CDN 地址并预连接 CDN。
* 修正插件资源 CDN 路径匹配。

= 1.0.2 =
* 插件诞生
 
== Upgrade Notice ==
 
= 1.0.2 =
基本代码写入
 
== Arbitrary section ==
 
此插件由云云朮制作
