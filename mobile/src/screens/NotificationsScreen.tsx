import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  FlatList,
  Image,
  TouchableOpacity,
  StyleSheet,
  ActivityIndicator,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { colors } from '../theme/colors';
import { api, getFullImageUrl } from '../services/api';

export const NotificationsScreen = ({ navigation }: any) => {
  const [notifications, setNotifications] = useState<any[]>([]);
  const [isLoading, setIsLoading] = useState(true);

  const fetchNotifications = async () => {
    try {
      const res = await api.get('/notifications');
      if (res.data?.success && res.data?.data) {
        setNotifications(res.data.data.notifications || []);
      }
    } catch (e) {
      console.warn('Failed to load notifications:', e);
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    fetchNotifications();
  }, []);

  const handleMarkAllRead = async () => {
    try {
      await api.post('/notifications/mark-read');
      setNotifications(prev => prev.map(n => ({ ...n, opened: 'yes' })));
    } catch (e) {
      // silent
    }
  };

  const getNotificationIcon = (message: string) => {
    const text = message.toLowerCase();
    if (text.includes('like') || text.includes('react')) {
      return <Ionicons name="heart" size={18} color="#ef4444" />;
    }
    if (text.includes('comment')) {
      return <Ionicons name="chatbubble" size={18} color={colors.primary} />;
    }
    if (text.includes('friend') || text.includes('request')) {
      return <Ionicons name="person-add" size={18} color="#10b981" />;
    }
    if (text.includes('mention') || text.includes('tagged')) {
      return <Ionicons name="at" size={18} color="#f59e0b" />;
    }
    return <Ionicons name="notifications" size={18} color={colors.primary} />;
  };

  const renderItem = ({ item }: { item: any }) => {
    const isUnread = item.opened === 'no';

    return (
      <TouchableOpacity
        style={[styles.card, isUnread && styles.unreadCard]}
        activeOpacity={0.7}
        onPress={() => {
          if (item.link && item.link.includes('post.php?id=')) {
            const id = item.link.split('id=')[1];
            navigation.navigate('PostDetail', { postId: parseInt(id, 10) });
          }
        }}
      >
        <Image
          source={{ uri: getFullImageUrl(item.avatar) }}
          style={styles.avatar}
        />
        <View style={styles.cardContent}>
          <Text style={styles.messageText}>{item.message}</Text>
          <Text style={styles.timeText}>{item.time_ago}</Text>
        </View>
        <View style={styles.iconWrap}>
          {getNotificationIcon(item.message)}
          {isUnread && <View style={styles.unreadDot} />}
        </View>
      </TouchableOpacity>
    );
  };

  return (
    <View style={styles.container}>
      <View style={styles.headerRow}>
        <Text style={styles.headerTitle}>Recent Notifications</Text>
        {notifications.some(n => n.opened === 'no') && (
          <TouchableOpacity onPress={handleMarkAllRead}>
            <Text style={styles.markReadText}>Mark all as read</Text>
          </TouchableOpacity>
        )}
      </View>

      {isLoading ? (
        <View style={styles.center}>
          <ActivityIndicator size="large" color={colors.primary} />
        </View>
      ) : (
        <FlatList
          data={notifications}
          keyExtractor={(item) => item.id.toString()}
          renderItem={renderItem}
          contentContainerStyle={{ padding: 16 }}
          ListEmptyComponent={
            <View style={styles.empty}>
              <Ionicons name="notifications-outline" size={54} color={colors.textLight} />
              <Text style={styles.emptyTitle}>No Notifications</Text>
              <Text style={styles.emptySubtitle}>You're completely caught up with your updates.</Text>
            </View>
          }
        />
      )}
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: colors.background,
  },
  headerRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 16,
    paddingVertical: 12,
    backgroundColor: colors.cardBackground,
    borderBottomWidth: 1,
    borderBottomColor: colors.borderSubtle,
  },
  headerTitle: {
    color: colors.text,
    fontSize: 15,
    fontWeight: '700',
  },
  markReadText: {
    color: colors.primary,
    fontSize: 13,
    fontWeight: '600',
  },
  center: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
  card: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.cardBackground,
    borderRadius: 14,
    padding: 14,
    marginBottom: 10,
    borderWidth: 1,
    borderColor: colors.cardBorder,
  },
  unreadCard: {
    borderColor: colors.primary,
    backgroundColor: 'rgba(56, 189, 248, 0.05)',
  },
  avatar: {
    width: 44,
    height: 44,
    borderRadius: 22,
    backgroundColor: colors.borderSubtle,
  },
  cardContent: {
    flex: 1,
    marginLeft: 12,
    marginRight: 8,
  },
  messageText: {
    color: colors.text,
    fontSize: 14,
    lineHeight: 20,
  },
  timeText: {
    color: colors.textLight,
    fontSize: 12,
    marginTop: 4,
  },
  iconWrap: {
    alignItems: 'center',
    justifyContent: 'center',
    position: 'relative',
  },
  unreadDot: {
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: colors.primary,
    position: 'absolute',
    top: -4,
    right: -4,
  },
  empty: {
    alignItems: 'center',
    paddingTop: 80,
    paddingHorizontal: 30,
  },
  emptyTitle: {
    color: colors.text,
    fontSize: 17,
    fontWeight: '700',
    marginTop: 14,
  },
  emptySubtitle: {
    color: colors.textMuted,
    fontSize: 14,
    textAlign: 'center',
    marginTop: 6,
  },
});
